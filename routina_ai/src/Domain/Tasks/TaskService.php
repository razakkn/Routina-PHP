<?php

declare(strict_types=1);

namespace Routina\Domain\Tasks;

use Routina\Core\Database;

final class TaskService
{
    public function create(string $title, string $householdId = 'demo', ?string $dueAt = null): array
    {
        $title = trim($title);
        if ($title === '') {
            throw new \InvalidArgumentException('title is required');
        }

        $createdAt = gmdate('c');
        $statement = Database::connection()->prepare(
            'INSERT INTO tasks (household_id, title, due_at, created_at) VALUES (:household_id, :title, :due_at, :created_at)'
        );
        $statement->execute([
            'household_id' => $householdId,
            'title' => $title,
            'due_at' => $dueAt,
            'created_at' => $createdAt,
        ]);

        return $this->find((int) Database::connection()->lastInsertId());
    }

    public function complete(int $id, string $householdId = 'demo'): array
    {
        $statement = Database::connection()->prepare(
            'UPDATE tasks SET completed_at = :completed_at WHERE id = :id AND household_id = :household_id'
        );
        $statement->execute([
            'completed_at' => gmdate('c'),
            'id' => $id,
            'household_id' => $householdId,
        ]);

        return $this->find($id);
    }

    public function today(string $householdId = 'demo'): array
    {
        $statement = Database::connection()->prepare(
            'SELECT * FROM tasks WHERE household_id = :household_id AND completed_at IS NULL ORDER BY due_at IS NULL, due_at, id DESC'
        );
        $statement->execute(['household_id' => $householdId]);
        return $statement->fetchAll() ?: [];
    }

    private function find(int $id): array
    {
        $statement = Database::connection()->prepare('SELECT * FROM tasks WHERE id = :id');
        $statement->execute(['id' => $id]);
        $task = $statement->fetch();
        if (!is_array($task)) {
            throw new \RuntimeException('Task not found');
        }
        return $task;
    }
}
