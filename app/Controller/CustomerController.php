<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use App\Utils\Idempotency;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDO;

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

        $totalCustomers = (int) $this->db
            ->runQuery('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL')
            ->fetchColumn();
        $totalPages = max(1, (int) ceil($totalCustomers / $limit));

        $customers = $this->db->runQuery(
            'SELECT * FROM customers WHERE deleted_at IS NULL ORDER BY id DESC LIMIT ? OFFSET ?',
            [$limit, $offset]
        )->fetchAll(PDO::FETCH_ASSOC);

        $this->app->render('customers/index', [
            'customers' => $customers,
            'currentPage' => $page,
            'totalPages' => $totalPages,
        ]);
    }

    public function create(): void
    {
        $this->app->render('customers/create', ['data' => []]);
    }

    public function store(): void
    {
        $data = $this->app->request()->data;
        $errors = $this->validate($data);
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

            $customer = new Customer($this->db);
            $customer->name = trim((string) $data['name']);
            $customer->email = trim((string) $data['email']);
            $customer->phone = trim((string) $data['phone']);
            $customer->address = trim((string) ($data['address'] ?? ''));
            $customer->city = trim((string) ($data['city'] ?? ''));
            $customer->save();
            $this->db->commit();
        } catch (\Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->app->redirect('/customers');
    }

    public function show(int $id): void
    {
        $customer = new Customer($this->db);
        $customer->find($id);
        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('customers/show', ['customer' => $customer]);
    }

    public function edit(int $id): void
    {
        $customer = new Customer($this->db);
        $customer->find($id);
        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $this->app->render('customers/edit', ['customer' => $customer]);
    }

    public function update(int $id): void
    {
        $customer = new Customer($this->db);
        $customer->find($id);
        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $data = $this->app->request()->data;
        $errors = $this->validate($data);
        if ($errors !== []) {
            $this->app->render('customers/edit', ['errors' => $errors, 'customer' => $customer]);
            return;
        }

        $customer->name = trim((string) $data['name']);
        $customer->email = trim((string) $data['email']);
        $customer->phone = trim((string) $data['phone']);
        $customer->address = trim((string) ($data['address'] ?? ''));
        $customer->city = trim((string) ($data['city'] ?? ''));
        $customer->save();
        $this->app->redirect('/customers');
    }

    public function delete(int $id): void
    {
        $customer = new Customer($this->db);
        $customer->find($id);
        if (!$customer->isHydrated() || $customer->deleted_at !== null) {
            $this->app->halt(404, 'Client introuvable.');
            return;
        }

        $customer->deleted_at = date('Y-m-d H:i:s');
        $customer->save();
        $this->db->insert('audit_logs', [
            'user_id' => (int) $this->session->get('user_id'),
            'action' => 'soft_delete',
            'entity_type' => 'customers',
            'entity_id' => $id,
        ]);
        $this->app->redirect('/customers');
    }

    /** @return array<string,string> */
    private function validate(Collection $data): array
    {
        $errors = [];
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if (strlen($name) < 1 || strlen($name) > 120) {
            $errors['name'] = 'Le nom doit contenir entre 1 et 120 caractères.';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email invalide.';
        }
        if (strlen($phone) < 6 || strlen($phone) > 20) {
            $errors['phone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        return $errors;
    }
}
