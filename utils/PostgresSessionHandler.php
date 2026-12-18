<?php

final class PostgresSessionHandler implements SessionHandlerInterface {
    private PDO $pdo;
    private ?string $lockedSessionId = null;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    public function open(string $path, string $name): bool {
        return true;
    }

    public function close(): bool {
        if ($this->lockedSessionId !== null) {
            $stmt = $this->pdo->prepare('SELECT pg_advisory_unlock(hashtextextended(:session_id, 0))');
            $stmt->execute(['session_id' => $this->lockedSessionId]);
            $this->lockedSessionId = null;
        }
        return true;
    }

    public function read(string $id): string|false {
        $stmt = $this->pdo->prepare('SELECT pg_advisory_lock(hashtextextended(:session_id, 0))');
        $stmt->execute(['session_id' => $id]);
        $this->lockedSessionId = $id;

        $stmt = $this->pdo->prepare(
            'SELECT payload, last_activity FROM campusone_sessions WHERE session_id = :session_id'
        );
        $stmt->execute(['session_id' => $id]);
        $row = $stmt->fetch();
        if (!$row) {
            return '';
        }

        if ((int) $row['last_activity'] < time() - (int) ini_get('session.gc_maxlifetime')) {
            $this->destroy($id);
            return '';
        }

        $payload = base64_decode((string) $row['payload'], true);
        if ($payload === false) {
            throw new RuntimeException('Stored PHP session payload is invalid.');
        }
        return $payload;
    }

    public function write(string $id, string $data): bool {
        $stmt = $this->pdo->prepare(
            'INSERT INTO campusone_sessions (session_id, payload, last_activity)
             VALUES (:session_id, :payload, :last_activity)
             ON CONFLICT (session_id) DO UPDATE
             SET payload = EXCLUDED.payload, last_activity = EXCLUDED.last_activity'
        );
        return $stmt->execute([
            'session_id' => $id,
            'payload' => base64_encode($data),
            'last_activity' => time(),
        ]);
    }

    public function destroy(string $id): bool {
        $stmt = $this->pdo->prepare('DELETE FROM campusone_sessions WHERE session_id = :session_id');
        return $stmt->execute(['session_id' => $id]);
    }

    public function gc(int $max_lifetime): int|false {
        $stmt = $this->pdo->prepare(
            'DELETE FROM campusone_sessions WHERE last_activity < :cutoff'
        );
        if (!$stmt->execute(['cutoff' => time() - $max_lifetime])) {
            return false;
        }
        return $stmt->rowCount();
    }
}
