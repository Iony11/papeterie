<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 */

use App\Controller\HomeController;
use App\Controller\PostController;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;
use App\Controller\CustomerController;

use App\Middleware\AuthMiddleware;
use App\Controller\AuthController;

use App\Controller\CategoryController;


$router->group('', function (Router $router) use ($config) {
    $router->get('/', [HomeController::class, 'index']);

    // Posts demo requires SimplePdo (PostController). Skip when DB is disabled.
    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);

        $router->group('/api', function (Router $router) {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
// Route publique pour voir la liste
$router->get('/customers', [CustomerController::class, 'index']);


// Routes protégées (Création, Modification, Suppression, Détail)
$router->group('/customers', function(Router $router) {
    $router->get('/create', [CustomerController::class, 'create']);
    $router->post('/', [CustomerController::class, 'store']);
    $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
    $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
    $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
    $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
}, [AuthMiddleware::class]);



$router->get('/login', [AuthController::class, 'login']);
$router->post('/login', [AuthController::class, 'authenticate']);
$router->get('/logout', [AuthController::class, 'logout']);
// // Routes pour les clients
// $router->group('/customers', function(Router $router) {
//     // La liste est accessible à tous
//     $router->get('', [CustomerController::class, 'index']); 
    
//     // Routes protégées
//     $router->get('/create', [CustomerController::class, 'create']);
//     $router->post('/', [CustomerController::class, 'store']);
//     $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
//     $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
//     $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
//     $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
// }, [AuthMiddleware::class]); // <-- La correction est ici : on passe le middleware en 3ème argument

$router->get('/customers/create', [CustomerController::class, 'create']);
$router->post('/customers', [CustomerController::class, 'store']);
$router->get('/customers/@id', [CustomerController::class, 'show']);
$router->get('/customers/@id/edit', [CustomerController::class, 'edit']);
$router->post('/customers/@id', [CustomerController::class, 'update']);
$router->post('/customers/@id/delete', [CustomerController::class, 'delete']);

    // Routes Catégories
    $router->get('/categories', [CategoryController::class, 'index']);
    $router->get('/categories/create', [CategoryController::class, 'create']);
    $router->post('/categories', [CategoryController::class, 'store']);
    $router->get('/categories/@id:[0-9]+', [CategoryController::class, 'show']);
    $router->get('/categories/@id:[0-9]+/edit', [CategoryController::class, 'edit']);
    $router->post('/categories/@id:[0-9]+', [CategoryController::class, 'update']);
    $router->post('/categories/@id:[0-9]+/delete', [CategoryController::class, 'destroy']);

