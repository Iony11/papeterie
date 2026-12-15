<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Category;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use App\Utils\Idempotency;

class CategoryController
{
    /** @var Engine */
    private $app;

    /** @var Category */
    private $model;
    /** @var SimplePdo */
    private $db;
    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
    public function __construct(Engine $app, Category $model, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->model = $model;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $this->app->render('categories/index', [
            'categories' => $this->model->all(),
            'can_manage' => $this->canManage(),
        ]);
    }

    public function show(string $id): void
    {
        $id = (int) $id;
        $category = $this->model->find($id);
        if (!$category) {
            $this->app->halt(404, "La catégorie demandée n'existe pas.");
            return;
        }

        $this->app->render('categories/show', [
            'category' => $category,
            'can_manage' => $this->canManage(),
        ]);
    }

    public function create(): void
    {
        $this->app->render('categories/form', [
            'category' => null,
            'action' => '/categories',
            'title' => 'Nouvelle catégorie',
        ]);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $this->db->beginTransaction();
        try {
            $claimed = Idempotency::claim($this->db, (string) ($data->request_token ?? ''));
            if ($claimed === false) {
                $this->db->rollBack();
                $this->app->redirect('/categories');
                return;
            }

            $id = $this->model->create([
                'name' => trim((string) $data['name']),
                'description' => trim((string) ($data['description'] ?? '')),
            ]);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        $this->app->redirect('/categories/' . $id);
    }

    public function edit(string $id): void
    {
        $id = (int) $id;
        $category = $this->model->find($id);
        if (!$category) {
            $this->app->halt(404, "La catégorie demandée n'existe pas.");
            return;
        }

        $this->app->render('categories/form', [
            'category' => $category,
            'action' => '/categories/' . $id,
            'title' => 'Modifier la catégorie',
        ]);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        if (!$this->model->find($id)) {
            $this->app->halt(404, "La catégorie demandée n'existe pas.");
            return;
        }

        $data = $this->app->request()->data;
        $this->model->update($id, [
            'name' => trim((string) $data['name']),
            'description' => trim((string) ($data['description'] ?? '')),
        ]);
        $this->app->redirect('/categories/' . $id);
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        if ($this->model->delete($id)) {
            $this->db->insert('audit_logs', [
                'user_id' => (int) $this->session->get('user_id'),
                'action' => 'soft_delete',
                'entity_type' => 'categories',
                'entity_id' => $id,
            ]);
        }
        $this->app->redirect('/categories');
    }

    private function canManage(): bool
    {
        return in_array($this->session->get('user_role'), ['administrateur', 'gestionnaire'], true);
    }
}
