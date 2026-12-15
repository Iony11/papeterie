<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Model\Customer;
use flight\Engine;
use flight\Session;
use flight\database\SimplePdo;

abstract class CustomerApiController
{
    protected Engine $app;
    protected Customer $customers;
    protected Session $session;

    public function __construct(Engine $app, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->customers = new Customer($db);
        $this->session = $session;
    }

    /** @return array<string,mixed> */
    abstract protected function present(Customer $customer): array;

    /** @param array<string,mixed> $errors */
    abstract protected function validationError(array $errors): void;

    /** @param array<string,mixed> $data */
    abstract protected function listResponse(array $data, int $page, int $limit, int $total): void;

    abstract protected function notFound(): void;

    protected function apiError(string $message, int $status, string $code = 'REQUEST_ERROR'): void
    {
        $this->app->json(['erreur' => $message], $status);
    }

    /** @param array<string,mixed> $query */
    protected function listCustomers(array $query, bool $versionTwo): void
    {
        $page = max(1, (int) ($query['page'] ?? 1));
        $limit = min(100, max(1, (int) ($query['limite'] ?? $query['limit'] ?? 10)));
        $city = isset($query['city']) && is_string($query['city']) ? $query['city'] : null;
        $total = $this->customers->countActive(null, $city);
        $rows = $this->customers->listActive(null, $city, $versionTwo ? $limit : null, $versionTwo ? ($page - 1) * $limit : 0);
        $items = array_map(fn (Customer $customer): array => $this->present($customer), $rows);
        $this->listResponse($items, $page, $limit, $total);
    }

    public function show(string $id): void
    {
        $id = (int) $id;
        $customer = $this->customers->findActive($id);
        if ($customer === null) {
            $this->notFound();
            return;
        }
        $this->app->json($this->present($customer));
    }

    public function create(): void
    {
        $data = $this->jsonBody();
        if ($data === null) {
            $this->apiError('Corps JSON invalide', 400);
            return;
        }
        $errors = $this->customers->validate($data);
        if ($errors !== []) {
            $this->validationError($errors);
            return;
        }
        $id = $this->customers->createFromData($data);
        $created = $this->customers->findActive($id);
        if ($created === null) {
            $this->apiError('Impossible de relire le client créé', 500);
            return;
        }
        $this->app->response()->header('Location', $this->resourceUrl($id));
        $this->app->json($this->present($created), 201);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        if ($this->customers->findActive($id) === null) {
            $this->notFound();
            return;
        }
        $data = $this->jsonBody();
        if ($data === null) {
            $this->apiError('Corps JSON invalide', 400);
            return;
        }
        $errors = $this->customers->validate($data);
        if ($errors !== []) {
            $this->validationError($errors);
            return;
        }
        $this->customers->updateFromData($id, $data);
        $updated = $this->customers->findActive($id);
        if ($updated === null) {
            $this->notFound();
            return;
        }
        $this->app->json($this->present($updated));
    }

    public function delete(string $id): void
    {
        $id = (int) $id;
        if (!$this->customers->softDelete($id, (int) $this->session->get('user_id'))) {
            $this->notFound();
            return;
        }
        $this->app->response()->status(204);
    }

    /** @return array<string,mixed>|null */
    protected function jsonBody(): ?array
    {
        $decoded = json_decode($this->app->request()->getBody(), true);
        return is_array($decoded) ? $decoded : null;
    }

    protected function resourceUrl(int $id): string
    {
        return '/api/clients/' . $id;
    }
}
