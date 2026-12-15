<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Customer;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CustomerPaginationTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE customers (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                email TEXT NOT NULL,
                phone TEXT NOT NULL,
                address TEXT NULL,
                city TEXT NULL,
                deleted_at TEXT NULL,
                created_at TEXT NULL,
                updated_at TEXT NULL
            )'
        );
        $this->db->exec(
            "INSERT INTO customers (name, email, phone, city) VALUES
                ('Older', 'older@example.test', '0341234567', 'Antananarivo'),
                ('Newer', 'newer@example.test', '0341234568', 'Antananarivo'),
                ('Other city', 'other@example.test', '0341234569', 'Toamasina')"
        );
    }

    public function testListActiveAppliesCityFilterLimitAndOffset(): void
    {
        $customers = new Customer($this->db);

        $firstPage = $customers->listActive(null, 'Antananarivo', 1, 0);
        $secondPage = $customers->listActive(null, 'Antananarivo', 1, 1);

        $this->assertCount(1, $firstPage);
        $this->assertCount(1, $secondPage);
        $this->assertSame('Newer', $firstPage[0]->name);
        $this->assertSame('Older', $secondPage[0]->name);
        $this->assertSame(2, $customers->countActive(null, 'Antananarivo'));
    }
}
