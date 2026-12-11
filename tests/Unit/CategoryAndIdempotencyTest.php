<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Model\Category;
use App\Utils\Idempotency;
use flight\database\SimplePdo;
use PHPUnit\Framework\TestCase;

class CategoryAndIdempotencyTest extends TestCase
{
    private SimplePdo $db;

    protected function setUp(): void
    {
        $this->db = new SimplePdo('sqlite::memory:');
        $this->db->exec(
            'CREATE TABLE categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name TEXT NOT NULL,
                description TEXT NULL,
                deleted_at TEXT NULL,
                updated_at TEXT NULL
            )'
        );
        $this->db->exec(
            'CREATE TABLE form_submission_tokens (
                token TEXT PRIMARY KEY,
                created_at TEXT NOT NULL DEFAULT (datetime(\'now\'))
            )'
        );
    }

    public function testSoftDeletedCategoryCanBeRestoredOrPermanentlyRemoved(): void
    {
        $category = new Category($this->db);
        $id = $category->create(['name' => 'Cahiers', 'description' => 'Papier']);

        $this->assertCount(1, $category->all());
        $this->assertTrue($category->delete($id));
        $this->assertNull($category->find($id));
        $this->assertCount(1, $category->trashed());

        $this->assertTrue($category->restore($id));
        $this->assertCount(1, $category->all());
        $this->assertCount(0, $category->trashed());

        $this->assertTrue($category->delete($id));
        $this->assertTrue($category->forceDelete($id));
        $this->assertCount(0, $category->trashed());
    }

    public function testSubmissionTokenIsClaimedOnlyOnce(): void
    {
        $token = str_repeat('a', 64);

        $this->db->beginTransaction();
        $this->assertTrue(Idempotency::claim($this->db, $token));
        $this->db->commit();

        $this->db->beginTransaction();
        $this->assertFalse(Idempotency::claim($this->db, $token));
        $this->db->rollBack();
    }

    public function testInvalidSubmissionTokenIsIgnored(): void
    {
        $this->db->beginTransaction();
        $this->assertNull(Idempotency::claim($this->db, 'invalid'));
        $this->db->rollBack();
    }
}
