<?php
namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    protected Engine $app;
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
            $this->app->halt(403, 'Accès refusé. Vous devez être connecté.');
            return;
        }

        $role = $this->session->get('user_role', 'visiteur');
        if ($role !== 'gestionnaire' && $role !== 'administrateur') {
            $this->app->halt(403, 'Accès refusé. Droits insuffisants.');
        }
    }
}
