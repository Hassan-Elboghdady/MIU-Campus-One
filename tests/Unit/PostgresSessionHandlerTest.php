<?php
declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../utils/PostgresSessionHandler.php';

final class PostgresSessionHandlerTest extends TestCase {
    public function testReadsWritesAndReleasesLockedSession(): void {
        $pdo = new FakePDO();
        $payload = "user|s:3:\"123\";";
        $pdo->queueRows('SELECT payload, last_activity FROM campusone_sessions', [[
            'payload' => base64_encode($payload),
            'last_activity' => time(),
        ]]);
        $handler = new PostgresSessionHandler($pdo);

        $this->assertSame($payload, $handler->read('session-id'));
        $this->assertTrue($handler->write('session-id', "raw\0session"));
        $this->assertTrue($handler->close());

        $writes = array_values(array_filter(
            $pdo->executions,
            static fn(array $execution): bool => str_contains($execution['query'], 'INSERT INTO campusone_sessions')
        ));
        $this->assertCount(1, $writes);
        $this->assertSame(base64_encode("raw\0session"), $writes[0]['params']['payload']);
        $this->assertSame(
            'SELECT pg_advisory_unlock(hashtextextended(:session_id, 0))',
            trim($pdo->executions[count($pdo->executions) - 1]['query'])
        );
    }

    public function testExpiredSessionIsDeletedAndReadAsEmpty(): void {
        $pdo = new FakePDO();
        $pdo->queueRows('SELECT payload, last_activity FROM campusone_sessions', [[
            'payload' => base64_encode('expired'),
            'last_activity' => time() - (int) ini_get('session.gc_maxlifetime') - 1,
        ]]);
        $handler = new PostgresSessionHandler($pdo);

        $this->assertSame('', $handler->read('expired-session'));
        $this->assertTrue(str_contains($pdo->executions[2]['query'], 'DELETE FROM campusone_sessions'));
        $handler->close();
    }
}
