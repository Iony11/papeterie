<?php

declare(strict_types=1);

namespace App\Controller\Api\V1;

use App\Controller\Api\CustomerApiController;
use App\Model\Customer;

class CustomerController extends CustomerApiController
{
    public function index(): void
    {
        $this->listCustomers([], false);
    }

    protected function resourceUrl(int $id): string
    {
        return '/api/v1/clients/' . $id;
    }

    protected function present(Customer $customer): array
    {
        return $customer->toPublicArray();
    }

    protected function validationError(array $errors): void
    {
        $message = implode(' ', array_map(static function (string $field, string $error): string {
            return $field . ' : ' . $error;
        }, array_keys($errors), array_values($errors)));
        $this->app->json(['erreur' => $message], 400);
    }

    protected function listResponse(array $data, int $page, int $limit, int $total): void
    {
        $this->app->json($data);
    }

    protected function notFound(): void
    {
        $this->app->json(['erreur' => 'Client introuvable'], 404);
    }
}
