<?php

declare(strict_types=1);

namespace App\Controller\Api\V2;

use App\Controller\Api\CustomerApiController;
use App\Model\Customer;

class CustomerController extends CustomerApiController
{
    public function index(): void
    {
        $query = $this->app->request()->query;
        $this->listCustomers(is_array($query) ? $query : [], true);
    }

    protected function resourceUrl(int $id): string
    {
        return '/api/v2/clients/' . $id;
    }

    protected function present(Customer $customer): array
    {
        $data = $customer->toPublicArray();
        return [
            'id' => $data['id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'telephone' => $data['phone'],
            'address' => $data['address'],
            'city' => $data['city'],
            'createdAt' => $data['created_at'],
            'updatedAt' => $data['updated_at'],
        ];
    }

    protected function validationError(array $errors): void
    {
        $this->app->json(['erreur' => [
            'code' => 'VALIDATION',
            'message' => 'Les données du client sont invalides.',
            'champs' => $errors,
        ]], 400);
    }

    protected function listResponse(array $data, int $page, int $limit, int $total): void
    {
        $this->app->json(['data' => $data, 'meta' => [
            'page' => $page,
            'limite' => $limit,
            'total' => $total,
        ]]);
    }

    protected function notFound(): void
    {
        $this->app->json(['erreur' => [
            'code' => 'NOT_FOUND',
            'message' => 'Client introuvable.',
            'champs' => new \stdClass(),
        ]], 404);
    }
}
