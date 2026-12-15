<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class DataAccessMiddleware
{
    private Engine $app;
    private Session $session;

    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): void
    {
        if (!is_numeric($this->session->get('user_id'))) {
            $this->app->redirect('/login');
            return;
        }

        $role = $this->session->get('user_role', 'visiteur');
        if (!in_array($role, ['administrateur', 'gestionnaire', 'utilisateur'], true)) {
            $this->app->redirect('/posts');
        }
    }
}
