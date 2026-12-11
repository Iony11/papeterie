<?php

declare(strict_types=1);

namespace App\Model;

use flight\database\SimplePdo;
use flight\util\Collection;
use PDO;

class Category
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /** @return array<int,Collection|array<string,mixed>> */
    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM categories WHERE deleted_at IS NULL ORDER BY name ASC');
    }

    /** @return array<string,mixed>|null */
    public function find(int $id): ?array
    {
        $row = $this->db->runQuery(
            'SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL',
            [$id]
        )->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    /** @param array{name:string,description?:string|null} $data */
    public function create(array $data): int
    {
        return (int) $this->db->insert('categories', [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
    }

    /** @param array{name:string,description?:string|null} $data */
    public function update(int $id, array $data): bool
    {
        return $this->db->update('categories', [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ? AND deleted_at IS NULL', [$id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->update('categories', [
            'deleted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ? AND deleted_at IS NULL', [$id]) > 0;
    }

    /** @return array<int,Collection|array<string,mixed>> */
    public function trashed(): array
    {
        return $this->db->fetchAll('SELECT * FROM categories WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC');
    }

    public function restore(int $id): bool
    {
        return $this->db->update('categories', [
            'deleted_at' => null,
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ? AND deleted_at IS NOT NULL', [$id]) > 0;
    }

    public function forceDelete(int $id): bool
    {
        return $this->db->delete('categories', 'id = ? AND deleted_at IS NOT NULL', [$id]) > 0;
    }
}
