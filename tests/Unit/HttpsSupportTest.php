<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../utils/https.php';
require_once __DIR__ . '/../../config/https.php';
require_once __DIR__ . '/../../controllers/MapController.php';

final class HttpsSupportTest extends TestCase {
    public function testDetectsDirectAndProxyHttpsRequests(): void {
        $this->assertFalse(isHttpsRequest(['HTTPS' => 'off', 'SERVER_PORT' => 80]));
        $this->assertTrue(isHttpsRequest(['HTTPS' => 'on']));
        $this->assertTrue(isHttpsRequest(['SERVER_PORT' => 443]));
        $this->assertTrue(isHttpsRequest(['HTTP_X_FORWARDED_PROTO' => 'https']));
        $this->assertTrue(isHttpsRequest(['HTTP_X_FORWARDED_SSL' => 'on']));
        $this->assertTrue(isHttpsRequest(['HTTP_CF_VISITOR' => '{"scheme":"https"}']));
        $this->assertTrue(isHttpsRequest(['REQUEST_SCHEME' => 'https']));
    }

    public function testLocalhostDetectionAndRedirectUrlConstruction(): void {
        $this->assertTrue(isLocalHostRequest(['HTTP_HOST' => 'localhost:8000']));
        $this->assertTrue(isLocalHostRequest(['HTTP_HOST' => '127.0.0.1:8080']));
        $this->assertTrue(isLocalHostRequest(['HTTP_HOST' => '[::1]:8443']));
        $this->assertFalse(isLocalHostRequest(['HTTP_HOST' => 'campusone.miuegypt.edu.eg']));

        $this->assertSame(
            'https://campusone.miuegypt.edu.eg/views/login.php?next=1',
            buildHttpsRedirectUrl(['HTTP_HOST' => 'campusone.miuegypt.edu.eg', 'REQUEST_URI' => '/views/login.php?next=1'])
        );
        $this->assertNull(buildHttpsRedirectUrl(['HTTP_HOST' => "bad.example\r\nInjected: 1", 'REQUEST_URI' => '/']));
    }

    public function testShouldEnforceHttpsRules(): void {
        $publicHttp = ['HTTP_HOST' => 'campusone.miuegypt.edu.eg', 'SERVER_PORT' => 80];
        $localHttp  = ['HTTP_HOST' => 'localhost:8000', 'SERVER_PORT' => 80];

        // Never forces in CLI SAPI
        $this->assertFalse(shouldEnforceHttps($publicHttp, ['FORCE_HTTPS' => 'true'], 'cli'));

        // Enforces in web SAPI for public domains under FORCE_HTTPS=true or APP_ENV=production
        $this->assertTrue(shouldEnforceHttps($publicHttp, ['FORCE_HTTPS' => 'true'], 'fpm-fcgi'));
        $this->assertTrue(shouldEnforceHttps($publicHttp, ['APP_ENV' => 'production'], 'apache2handler'));

        // Preserves http://localhost dev unless FORCE_HTTPS=always
        $this->assertFalse(shouldEnforceHttps($localHttp, ['FORCE_HTTPS' => 'true'], 'cli-server'));
        $this->assertTrue(shouldEnforceHttps($localHttp, ['FORCE_HTTPS' => 'always'], 'cli-server'));

        // Never redirects when already HTTPS
        $alreadyHttps = ['HTTP_HOST' => 'campusone.miuegypt.edu.eg', 'HTTP_X_FORWARDED_PROTO' => 'https'];
        $this->assertFalse(shouldEnforceHttps($alreadyHttps, ['FORCE_HTTPS' => 'always'], 'fpm-fcgi'));
    }

    public function testSecurityHeadersIncludeHstsOnlyOnHttps(): void {
        $httpHeaders = collectHttpsSecurityHeaders(['HTTP_HOST' => 'localhost:8000']);
        $this->assertArrayNotHasKey('Strict-Transport-Security', $httpHeaders);
        $this->assertSame('nosniff', $httpHeaders['X-Content-Type-Options']);

        $httpsHeaders = collectHttpsSecurityHeaders(['HTTP_X_FORWARDED_PROTO' => 'https']);
        $this->assertSame('max-age=31536000; includeSubDomains', $httpsHeaders['Strict-Transport-Security']);
        $this->assertSame('SAMEORIGIN', $httpsHeaders['X-Frame-Options']);
    }

    public function testSameOriginValidationHandlesProxyHttpsCleanly(): void {
        $ctrl = new MapController(new FakePDO());

        $ok = $ctrl->validateSameOrigin([
            'HTTP_ORIGIN'            => 'https://campusone.edu.eg',
            'HTTP_HOST'              => 'campusone.edu.eg',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        $this->assertNull($ok);

        $crossSite = $ctrl->validateSameOrigin([
            'HTTP_ORIGIN'            => 'https://evil.example',
            'HTTP_HOST'              => 'campusone.edu.eg',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        $this->assertNotNull($crossSite);
        $this->assertSame(403, $crossSite['status']);

        $cfg = getHttpsConfig(['FORCE_HTTPS' => 'true', 'APP_ENV' => 'production']);
        $this->assertSame('true', $cfg['forceHttps']);
        $this->assertSame(31536000, $cfg['hstsMaxAge']);
    }
}
