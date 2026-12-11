<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class AuthenticatedMiddleware
{
    /** @var Engine */
    private $app;
    /** @var Session */
    private $session;

    /**
     * @param Engine $app
     */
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
        }
    }
}
