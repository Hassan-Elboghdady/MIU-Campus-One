<?php
/**
 * Abstract BaseModel — Shared OOP Base Class for Domain Models
 *
 * Provides encapsulated DB handle injection, primary-key tracking,
 * array hydration, and JsonSerializable contract across all domain entities.
 */

abstract class BaseModel implements JsonSerializable {
    protected ?PDO $pdo = null;
    protected ?int $id = null;

    public function __construct(?PDO $pdo = null, array $data = []) {
        $this->pdo = $pdo;
        if (!empty($data)) {
            $this->hydrate($data);
        }
    }

    public function setPdo(?PDO $pdo): static {
        $this->pdo = $pdo;
        return $this;
    }

    protected function db(): PDO {
        if ($this->pdo === null) {
            require_once __DIR__ . '/../config/database.php';
            $this->pdo = Database::get();
        }
        return $this->pdo;
    }

    public function getId(): ?int {
        return $this->id;
    }

    public function setId(?int $id): static {
        $this->id = $id !== null ? (int) $id : null;
        return $this;
    }

    public function hydrate(array $data): static {
        if (array_key_exists('id', $data) && $data['id'] !== null && $data['id'] !== '') {
            $this->id = (int) $data['id'];
        }
        return $this;
    }

    abstract public function toArray(): array;

    public function jsonSerialize(): array {
        return $this->toArray();
    }
}
