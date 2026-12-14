<#
.SYNOPSIS
    Generates a local self-signed TLS certificate in certs/ for HTTPS testing
    with Apache, Nginx, Caddy, or stunnel in front of php -S 127.0.0.1:8000.
#>
$ErrorActionPreference = 'Stop'

$root = Split-Path -Parent $PSScriptRoot
$certDir = Join-Path $root 'certs'
if (-not (Test-Path $certDir)) {
    New-Item -ItemType Directory -Path $certDir | Out-Null
}

$crtPath = Join-Path $certDir 'campusone.crt'
$keyPath = Join-Path $certDir 'campusone.key'

$openssl = Get-Command openssl -ErrorAction SilentlyContinue
if ($openssl) {
    & $openssl.Source req -x509 -nodes -newkey rsa:2048 `
        -keyout $keyPath -out $crtPath -days 365 `
        -subj "/CN=localhost" `
        -addext "subjectAltName=DNS:localhost,IP:127.0.0.1"
    Write-Host "Generated TLS certificate at: $crtPath and $keyPath"
} else {
    $cert = New-SelfSignedCertificate -DnsName "localhost","127.0.0.1" -CertStoreLocation "Cert:\CurrentUser\My" -NotAfter (Get-Date).AddDays(365)
    $pfxPath = Join-Path $certDir 'campusone.pfx'
    $pwd = ConvertTo-SecureString -String "campusone-dev" -Force -AsPlainText
    Export-PfxCertificate -Cert $cert -FilePath $pfxPath -Password $pwd | Out-Null
    Write-Host "Generated Windows dev certificate (thumbprint $($cert.Thumbprint)) exported to $pfxPath."
}

Write-Host ""
Write-Host "Next steps to serve CampusOne over HTTPS locally:"
Write-Host "  1. Start PHP backend: C:\php\php.exe -S 127.0.0.1:8000"
Write-Host "  2. Terminate TLS on 8443 using Caddy/Nginx/Apache forwarding X-Forwarded-Proto: https -> 127.0.0.1:8000"
Write-Host "  3. Browse https://localhost:8443/views/login.php"
