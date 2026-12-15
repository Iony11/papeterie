<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class TrashController
{
    /** @var Engine */
    private $app;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $items = $this->db->fetchAll(
            "SELECT id, name, deleted_at, 'client' AS type, 'customers' AS entity_type FROM customers WHERE deleted_at IS NOT NULL
             UNION ALL
             SELECT id, name, deleted_at, 'catégorie' AS type, 'categories' AS entity_type FROM categories WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC"
        );

        $this->app->render('trash/index', [
            'items' => $items,
            'user_role' => $this->session->get('user_role', 'visiteur'),
            'csrf_token' => $this->csrfToken(),
        ]);
    }

    public function restore(string $entityType, int $id): void
    {
        if (!$this->validCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            return;
        }

        $table = $this->tableFor($entityType);
        if ($table === null) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $changed = $this->db->update($table, ['deleted_at' => null], 'id = ? AND deleted_at IS NOT NULL', [$id]);
        if ($changed > 0) {
            $this->logAction('restore', $entityType, $id);
        }

        $this->app->redirect('/trash');
    }

    public function restoreCustomer(string $id): void
    {
        $this->restore('customers', (int) $id);
    }

    public function restoreCategory(string $id): void
    {
        $this->restore('categories', (int) $id);
    }

    public function destroy(string $entityType, int $id): void
    {
        if (!$this->validCsrfToken()) {
            $this->app->halt(403, 'Le formulaire a expiré. Rechargez la page puis réessayez.');
            return;
        }

        if ($this->session->get('user_role') !== 'administrateur') {
            $this->app->halt(403, 'La suppression définitive est réservée à l’administrateur.');
            return;
        }

        $table = $this->tableFor($entityType);
        if ($table === null) {
            $this->app->halt(404, 'Élément introuvable.');
            return;
        }

        $this->db->beginTransaction();
        try {
            $deleted = $this->db->delete($table, 'id = ? AND deleted_at IS NOT NULL', [$id]);
            if ($deleted > 0) {
                $this->logAction('permanent_delete', $entityType, $id);
            }
            $this->db->commit();
        } catch (\Throwable $exception) {
            $this->db->rollBack();
            throw $exception;
        }

        $this->app->redirect('/trash');
    }

    public function destroyCustomer(string $id): void
    {
        $this->destroy('customers', (int) $id);
    }

    public function destroyCategory(string $id): void
    {
        $this->destroy('categories', (int) $id);
    }

    private function tableFor(string $entityType): ?string
    {
        if ($entityType === 'customers' || $entityType === 'categories') {
            return $entityType;
        }

        return null;
    }

    private function logAction(string $action, string $entityType, int $entityId): void
    {
        $userId = $this->session->get('user_id');
        $this->db->insert('audit_logs', [
            'user_id' => is_numeric($userId) ? (int) $userId : null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ]);
    }

    private function csrfToken(): string
    {
        $token = $this->session->get('trash_csrf_token');
        if (!is_string($token) || strlen($token) < 32) {
            $token = bin2hex(random_bytes(32));
            $this->session->set('trash_csrf_token', $token);
        }
        return $token;
    }

    private function validCsrfToken(): bool
    {
        $data = $this->app->request()->data;
        $token = (string) ($data->csrf_token ?? '');
        $expected = $this->session->get('trash_csrf_token');
        return is_string($expected) && hash_equals($expected, $token);
    }
}
