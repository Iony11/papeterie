<?php

/**
 * Application routes.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine $app
 * @var \App\Utils\Config $config
 */

use App\Controller\AuthController;
use App\Controller\CategoryController;
use App\Controller\CustomerController;
use App\Controller\HomeController;
use App\Controller\PostController;
use App\Controller\PreferenceController;
use App\Controller\TrashController;
use App\Middleware\AuthenticatedMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use App\Utils\DatabaseFactory;
use flight\net\Router;

$router->group('', function (Router $router) use ($config): void {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/login', [AuthController::class, 'login']);
    $router->post('/login', [AuthController::class, 'authenticate']);
    $router->get('/logout', [AuthController::class, 'logout']);

    // The customer list remains public; all customer mutations and detail pages require staff access.
    $router->get('/customers', [CustomerController::class, 'index']);
    $router->group('/customers', function (Router $router): void {
        $router->get('/create', [CustomerController::class, 'create']);
        $router->post('/', [CustomerController::class, 'store']);
        $router->get('/@id:[0-9]+', [CustomerController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
        $router->post('/@id:[0-9]+', [CustomerController::class, 'update']);
        $router->post('/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
    }, [AuthMiddleware::class]);

    $router->group('/categories', function (Router $router): void {
        $router->get('', [CategoryController::class, 'index']);
        $router->get('/create', [CategoryController::class, 'create']);
        $router->post('/', [CategoryController::class, 'store']);
        $router->get('/@id:[0-9]+', [CategoryController::class, 'show']);
        $router->get('/@id:[0-9]+/edit', [CategoryController::class, 'edit']);
        $router->post('/@id:[0-9]+', [CategoryController::class, 'update']);
        $router->post('/@id:[0-9]+/delete', [CategoryController::class, 'destroy']);
    }, [AuthMiddleware::class]);

    $router->group('/trash', function (Router $router): void {
        $router->get('', [TrashController::class, 'index']);
        $router->post('/customers/@id:[0-9]+/restore', [TrashController::class, 'restoreCustomer']);
        $router->post('/categories/@id:[0-9]+/restore', [TrashController::class, 'restoreCategory']);
        $router->post('/customers/@id:[0-9]+/delete', [TrashController::class, 'destroyCustomer']);
        $router->post('/categories/@id:[0-9]+/delete', [TrashController::class, 'destroyCategory']);
    }, [AuthMiddleware::class]);

    $router->group('/preferences', function (Router $router): void {
        $router->get('', [PreferenceController::class, 'index']);
        $router->post('/', [PreferenceController::class, 'update']);
    }, [AuthenticatedMiddleware::class]);

    if (DatabaseFactory::isEnabled($config)) {
        $router->get('/posts', [PostController::class, 'index']);
        $router->get('/posts/@id:[0-9]+', [PostController::class, 'show']);
        $router->group('/api', function (Router $router): void {
            $router->get('/posts', [PostController::class, 'apiIndex']);
            $router->get('/posts/@id:[0-9]+', [PostController::class, 'apiShow']);
        });
    }
}, [SecurityHeadersMiddleware::class]);
