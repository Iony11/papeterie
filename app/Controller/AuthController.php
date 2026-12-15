<?php

declare(strict_types=1);

namespace App\Controller;

use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDO;

class AuthController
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

    public function login(): void
    {
        if (is_numeric($this->session->get('user_id'))) {
            $this->redirectForRole((string) $this->session->get('user_role', ''));
            return;
        }

        $this->app->render('auth/login');
    }

    public function root(): void
    {
        $this->app->redirect('/login');
    }

    public function authenticate(): void
    {
        $data = $this->app->request()->data;
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');
        $user = $this->db->runQuery(
            'SELECT id, name, email, password, role FROM users WHERE email = ?',
            [$email]
        )->fetch(PDO::FETCH_ASSOC);

        if (
            is_array($user)
            && password_verify($password, (string) $user['password'])
            && in_array((string) $user['role'], ['administrateur', 'gestionnaire', 'utilisateur', 'visiteur'], true)
        ) {
            $this->session->regenerate(true);
            $this->session->set('user_id', (int) $user['id']);
            $this->session->set('user_name', (string) $user['name']);
            $this->session->set('user_role', (string) $user['role']);
            $this->redirectForRole((string) $user['role']);
            return;
        }

        $this->app->render('auth/login', ['error' => 'Email ou mot de passe incorrect.']);
    }

    private function redirectForRole(string $role): void
    {
        switch ($role) {
            case 'administrateur':
                $this->app->redirect('/categories');
                return;
            case 'gestionnaire':
            case 'utilisateur':
                $this->app->redirect('/customers');
                return;
            case 'visiteur':
                $this->app->redirect('/posts');
                return;
            default:
                $this->session->delete('user_id');
                $this->session->delete('user_name');
                $this->session->delete('user_role');
                $this->app->redirect('/login');
        }
    }

    public function logout(): void
    {
        $this->session->delete('user_id');
        $this->session->delete('user_name');
        $this->session->delete('user_role');
        $this->session->delete('language');
        $this->session->regenerate(true);
        $this->app->redirect('/login');
    }
}
