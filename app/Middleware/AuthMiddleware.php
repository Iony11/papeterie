<?php
namespace App\Middleware;

use flight\Engine;

class AuthMiddleware
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function before(array $params): void
    {
        // La session est déjà démarrée par bootstrap.php, mais on vérifie au cas où
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        // Vérification de la connexion
        if (!isset($_SESSION['user_id'])) {
            $this->app->halt(403, 'Accès refusé. Vous devez être connecté.');
        }

        // Vérification du rôle
        $role = $_SESSION['user_role'] ?? 'visiteur';
        if ($role !== 'gestionnaire' && $role !== 'administrateur') {
            $this->app->halt(403, 'Accès refusé. Droits insuffisants.');
        }
    }
}