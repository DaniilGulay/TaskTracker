<?php

declare(strict_types=1);

namespace App\Repository;

use PDO;
use PDOException;

final class TaskRepository
{
    private const SELECT_FIELDS = '
        t.id,
        t.title,
        t.description,
        t.status,
        t.requester,
        t.assignee_id,
        u.name AS assignee,
        t.created_at,
        t.updated_at
    ';

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAll(?string $status = null): array
    {
        $sql = 'SELECT ' . self::SELECT_FIELDS . '
            FROM tasks t
            LEFT JOIN users u ON u.id = t.assignee_id';

        $params = [];
        if ($status !== null) {
            $sql .= ' WHERE t.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY t.created_at DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return array_map([$this, 'mapRow'], $stmt->fetchAll());
    }

    public function findById(int $id): ?array
    {
        $sql = 'SELECT ' . self::SELECT_FIELDS . '
            FROM tasks t
            LEFT JOIN users u ON u.id = t.assignee_id
            WHERE t.id = :id
            LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row ? $this->mapRow($row) : null;
    }

    /**
     * @param array{title: string, description: ?string, requester: string, assignee_id: ?int} $data
     */
    public function create(array $data): array
    {
        $sql = 'INSERT INTO tasks (title, description, requester, assignee_id, status)
            VALUES (:title, :description, :requester, :assignee_id, :status)';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'requester' => $data['requester'],
            'assignee_id' => $data['assignee_id'],
            'status' => 'new',
        ]);

        $id = (int) $this->pdo->lastInsertId();
        $task = $this->findById($id);

        if ($task === null) {
            throw new PDOException('Failed to load created task');
        }

        return $task;
    }

    /**
     * @param array{status?: string, assignee_id?: ?int} $data
     */
    public function update(int $id, array $data): ?array
    {
        $fields = [];
        $params = ['id' => $id];

        if (array_key_exists('status', $data)) {
            $fields[] = 'status = :status';
            $params['status'] = $data['status'];
        }

        if (array_key_exists('assignee_id', $data)) {
            $fields[] = 'assignee_id = :assignee_id';
            $params['assignee_id'] = $data['assignee_id'];
        }

        if ($fields === []) {
            return $this->findById($id);
        }

        $fields[] = 'updated_at = CURRENT_TIMESTAMP';

        $sql = 'UPDATE tasks SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        if ($stmt->rowCount() === 0 && $this->findById($id) === null) {
            return null;
        }

        return $this->findById($id);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM tasks WHERE id = :id');
        $stmt->execute(['id' => $id]);

        return $stmt->rowCount() > 0;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function mapRow(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'title' => $row['title'],
            'description' => $row['description'],
            'status' => $row['status'],
            'requester' => $row['requester'],
            'assignee_id' => $row['assignee_id'] !== null ? (int) $row['assignee_id'] : null,
            'assignee' => $row['assignee'],
            'created_at' => $row['created_at'],
            'updated_at' => $row['updated_at'],
        ];
    }
}
