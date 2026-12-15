<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use App\Utils\Idempotency;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;

class CustomerController
{
    private Engine $app;
    private SimplePdo $db;
    private Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->db = $db;
        $this->session = $session;
    }

    public function index(): void
    {
        $query = $this->app->request()->query;
        $requestedPage = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $page = is_int($requestedPage) ? $requestedPage : 1;
        $limit = 10;
        $offset = ($page - 1) * $limit;

        $model = new Customer($this->db);
        $totalCustomers = $model->countActive();
        $totalPages = max(1, (int) ceil($totalCustomers / $limit));
        $customers = $model->listActive(null, null, $limit, $offset);

        $this->app->render('customers/index', [
            'customers' => $customers,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'can_manage' => $this->canManage(),
        ]);
    }

    public function create(): void
    {
        $this->app->render('customers/create', ['data' => []]);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $payload = $this->customerPayload($data);
        $model = new Customer($this->db);
        $errors = $model->validate($payload);
        if ($errors !== []) {
            $this->app->render('customers/create', ['errors' => $errors, 'data' => $data]);
            return;
        }

        $this->db->beginTransaction();
        try {
            $claimed = Idempotency::claim($this->db, (string) ($data['request_token'] ?? ''));
            if ($claimed === false) {
                $this->db->rollBack();
                $this->app->redirect('/customers');
                return;
            }

            $model->createFromData($payload);
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->app->redirect('/customers');
    }

    public function show(string $id): void
    {
        $id = (int) $id;
        $customer = (new Customer($this->db))->findActive($id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('customers/show', [
            'customer' => $customer,
            'can_manage' => $this->canManage(),
        ]);
    }

    public function edit(string $id): void
    {
        $id = (int) $id;
        $customer = (new Customer($this->db))->findActive($id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('customers/edit', ['customer' => $customer]);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $model = new Customer($this->db);
        $customer = $model->findActive($id);
        if ($customer === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $payload = $this->customerPayload($data);
        $errors = $model->validate($payload);
        if ($errors !== []) {
            $this->app->render('customers/edit', ['errors' => $errors, 'customer' => $customer]);
            return;
        }

        $model->updateFromData($id, $payload);
        $this->app->redirect('/customers');
    }

    public function delete(string $id): void
    {
        $id = (int) $id;
        $model = new Customer($this->db);
        if ($model->findActive($id) === null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $model->softDelete($id, (int) $this->session->get('user_id'));
        $this->app->redirect('/customers');
    }

    /** @return array<string,mixed> */
    private function customerPayload(Collection $data): array
    {
        return [
            'name' => $data['name'] ?? '',
            'email' => $data['email'] ?? '',
            'phone' => $data['phone'] ?? '',
            'address' => $data['address'] ?? '',
            'city' => $data['city'] ?? '',
        ];
    }

    private function canManage(): bool
    {
        return in_array($this->session->get('user_role'), ['administrateur', 'gestionnaire'], true);
    }
}
