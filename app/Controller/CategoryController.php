<?php

namespace App\Controller;

use App\Model\Category;
use Twig\Environment;
use flight\Engine;

class CategoryController
{
    private Environment $twig;
    private Category $model;

    // FlightPHP/Dice injecte automatiquement Twig et Category
    public function __construct(Environment $twig, Category $model)
    {
        $this->twig = $twig;
        $this->model = $model;
    }

    public function index(): void
    {
        $categories = $this->model->all();
        echo $this->twig->render('categories/index.twig', [
            'categories' => $categories
        ]);
    }

    public function show(int $id): void
    {
        $category = $this->model->find($id);
        if (!$category) {
            $this->notFound();
            return;
        }
        echo $this->twig->render('categories/show.twig', ['category' => $category]);
    }

    public function create(): void
    {
        echo $this->twig->render('categories/form.twig', [
            'category' => null,
            'action'   => '/categories',
            'title'    => 'Nouvelle catégorie',
        ]);
    }

    public function store(): void
    {
        $data = \Flight::request()->data;
        $id = $this->model->create([
            'name' => trim($data->name),
            'description' => trim($data->description),
        ]);
        \Flight::redirect('/categories/' . $id);
    }

    public function edit(int $id): void
    {
        $category = $this->model->find($id);
        if (!$category) {
            $this->notFound();
            return;
        }
        echo $this->twig->render('categories/form.twig', [
            'category' => $category,
            'action'   => '/categories/' . $id,
            'title'    => 'Modifier la catégorie',
        ]);
    }

    public function update(int $id): void
    {
        $category = $this->model->find($id);
        if (!$category) {
            $this->notFound();
            return;
        }
        $data = \Flight::request()->data;
        $this->model->update($id, [
            'name' => trim($data->name),
            'description' => trim($data->description),
        ]);
        \Flight::redirect('/categories/' . $id);
    }

    public function destroy(int $id): void
    {
        $this->model->delete($id);
        \Flight::redirect('/categories');
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo $this->twig->render('errors/404.twig', [
            'message' => "La catégorie demandée n'existe pas."
        ]);
    }
}