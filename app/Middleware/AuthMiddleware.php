<?php
namespace App\Middleware;
use flight\Engine;

class AuthMiddleware
{
    protected Engine $app;

    public function __construct(ENgine $app)
    {
        $this->app =$app;
    }

    public function before(array $params): void
    {
        if (session_status()===PHP_SESSION_NONE){
            session_start();
        }

        if (!isset($_SESSION ['user_role'])) {
            $this->app->halt(403, 'Accces refuser> VOus devez etre connecter en tant que gestionnaire ou administrateur.');
        }
        $role =$_SESSION['user_role']??'visiteur';
        if ($role!== 'gestionnaire' && $role!== 'administreteur'){
            $this->app->halt(403, 'Acces refuser> Droits insuffisants.');
        }

    }
}
