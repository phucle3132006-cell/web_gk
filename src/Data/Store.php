<?php
declare(strict_types=1);

final class Store
{
    public function __construct(public PDO $db) {}

    public function run(string $sql, array $params = []): PDOStatement
    {
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement;
    }

    public function one(string $sql, array $params = []): ?array
    {
        return $this->run($sql, $params)->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    public function all(string $sql, array $params = []): array
    {
        return $this->run($sql, $params)->fetchAll(PDO::FETCH_ASSOC);
    }

    public function insertId(string $sql, array $params): ?int
    {
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite') {
            return $this->run($sql, $params)->rowCount() ? (int) $this->db->lastInsertId() : null;
        }
        $row = $this->one($sql . ' RETURNING id', $params);
        return $row ? (int) $row['id'] : null;
    }

    public function transaction(callable $work): mixed
    {
        $this->db->beginTransaction();
        try {
            $result = $work();
            $this->db->commit();
            return $result;
        } catch (Throwable $error) {
            $this->db->rollBack();
            throw $error;
        }
    }
}
