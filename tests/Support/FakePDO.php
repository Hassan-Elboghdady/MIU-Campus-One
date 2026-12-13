<?php
/**
 * Lightweight in-memory PDO / PDOStatement test double for offline PHPUnit tests.
 * Allows models and controllers to run without live PostgreSQL or pdo_sqlite.
 */

class FakePDOStatement extends PDOStatement {
    private FakePDO $pdoRef;
    private string $query;
    private array $rows = [];
    private int $cursor = 0;
    private int $affected = 1;

    public function __construct(FakePDO $pdo, string $query) {
        $this->pdoRef = $pdo;
        $this->query  = $query;
    }

    public function execute(?array $params = null): bool {
        $params = $params ?? [];
        $result = $this->pdoRef->recordExecution($this->query, $params);
        $this->rows     = $result['rows'] ?? [];
        $this->affected = $result['rowCount'] ?? count($this->rows);
        $this->cursor   = 0;
        return true;
    }

    public function fetch(int $mode = PDO::FETCH_DEFAULT, int $cursorOrientation = PDO::FETCH_ORI_NEXT, int $cursorOffset = 0): mixed {
        if (!isset($this->rows[$this->cursor])) {
            return false;
        }
        return $this->rows[$this->cursor++];
    }

    public function fetchAll(int $mode = PDO::FETCH_DEFAULT, mixed ...$args): array {
        $remaining = array_slice($this->rows, $this->cursor);
        $this->cursor = count($this->rows);
        return $remaining;
    }

    public function fetchColumn(int $column = 0): mixed {
        $row = $this->fetch();
        if ($row === false) {
            return false;
        }
        $values = array_values($row);
        return $values[$column] ?? false;
    }

    public function rowCount(): int {
        return $this->affected;
    }
}

class FakePDO extends PDO {
    /** @var array<int, array{pattern: string, handler: callable}> */
    private array $handlers = [];
    /** @var array<int, array{query: string, params: array}> */
    public array $executions = [];
    public bool $inTxn = false;
    public bool $committed = false;
    public bool $rolledBack = false;

    public function __construct() {
        // Intentionally skip PDO::__construct so tests need no live DSN/driver
    }

    public function whenQuery(string $pattern, callable $handler): self {
        $this->handlers[] = ['pattern' => $pattern, 'handler' => $handler];
        return $this;
    }

    public function queueRows(string $pattern, array $rows, ?int $rowCount = null): self {
        return $this->whenQuery($pattern, static fn() => [
            'rows'     => $rows,
            'rowCount' => $rowCount ?? count($rows),
        ]);
    }

    public function recordExecution(string $query, array $params): array {
        $this->executions[] = ['query' => $query, 'params' => $params];
        $normalized = (string) preg_replace('/\s+/', ' ', trim($query));
        foreach ($this->handlers as $entry) {
            if (stripos($normalized, $entry['pattern']) !== false) {
                $out = ($entry['handler'])($query, $params);
                if (isset($out['rows']) || isset($out['rowCount'])) {
                    return $out;
                }
                return ['rows' => is_array($out) ? $out : [], 'rowCount' => is_array($out) ? count($out) : 1];
            }
        }
        return ['rows' => [], 'rowCount' => 0];
    }

    public function prepare(string $query, array $options = []): PDOStatement|false {
        return new FakePDOStatement($this, $query);
    }

    public function query(string $query, ?int $fetchMode = null, mixed ...$fetchModeArgs): PDOStatement|false {
        $stmt = new FakePDOStatement($this, $query);
        $stmt->execute([]);
        return $stmt;
    }

    public function beginTransaction(): bool {
        $this->inTxn = true;
        return true;
    }

    public function commit(): bool {
        $this->inTxn = false;
        $this->committed = true;
        return true;
    }

    public function rollBack(): bool {
        $this->inTxn = false;
        $this->rolledBack = true;
        return true;
    }
}
