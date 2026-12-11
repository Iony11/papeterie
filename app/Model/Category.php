<?php

namespace App\Model;

use flight\database\SimplePdo;

class Category
{
    private SimplePdo $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        return $this->db->fetchAll('SELECT * FROM categories ORDER BY name ASC');
    }

    public function find(int $id): ?array
    {
        return $this->db->fetchOne('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public function create(array $data): int
    {
        return $this->db->insert('categories', [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);
    }

    public function update(int $id, array $data): bool
    {
        return $this->db->update('categories', [
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'updated_at' => date('Y-m-d H:i:s')
        ], ['id' => $id]) > 0;
    }

    public function delete(int $id): bool
    {
        return $this->db->delete('categories', ['id' => $id]) > 0;
    }
}
