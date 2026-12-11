<?php
namespace App\Controller;

use flight\Engine;
use App\Model\User;

class AuthController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    // Afficher le formulaire de connexion
    public function login()
    {
        // Si l'utilisateur est déjà connecté, on le redirige vers les clients
        if (isset($_SESSION['user_id'])) {
            $this->app->redirect('/customers');
        }
        $this->app->render('auth/login.twig');
    }

    // Traiter la soumission du formulaire
     // Traiter la soumission du formulaire
        public function authenticate()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $email = $_POST['email'] ?? '';
        $password = $_POST['password'] ?? '';

        $db = $this->app->db();
        $stmt = $db->prepare("SELECT * FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);
        $user = $stmt->fetch(\PDO::FETCH_OBJ);

        if ($user && !empty($user->password) && password_verify($password, $user->password)) {
            $_SESSION['user_id'] = $user->id;
            $_SESSION['user_name'] = $user->name;
            $_SESSION['user_role'] = $user->role;

            // Pour être sûr que la session est sauvegardée avant la redirection
            session_write_close(); 
            $this->app->redirect('/customers');
        } else {
            $this->app->render('auth/login.twig', ['error' => 'Email ou mot de passe incorrect.']);
        }
    }

    // Déconnexion
    public function logout()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        session_destroy();
        $this->app->redirect('/login');
    }
}