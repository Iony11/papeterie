<?php
namespace App\Controller;

use flight\Engine;
use App\Model\Customer;

class CustomerController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

        // Liste des clients avec pagination
        // Liste des clients avec pagination
      public function index()
    {
        $db = $this->app->db();
        
        $limit = 10;
        $page = isset($_GET['page']) && is_numeric($_GET['page']) && $_GET['page'] > 0 ? (int)$_GET['page'] : 1;
        $offset = ($page - 1) * $limit;

        $totalStmt = $db->query("SELECT COUNT(*) FROM customers");
        $totalCustomers = $totalStmt->fetchColumn();
        $totalPages = ceil($totalCustomers / $limit);

        $stmt = $db->prepare("SELECT * FROM customers ORDER BY id DESC LIMIT :limit OFFSET :offset");
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();
        
        // On récupère un tableau associatif, pas des objets Customer
        $customers = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        $this->app->render('customers/index.twig', [
            'customers' => $customers,
            'currentPage' => $page,
            'totalPages' => $totalPages
        ]);
    }
    // Formulaire de création
    public function create()
    {
        $this->app->render('customers/create.twig');
    }

    // Enregistrer un nouveau client
    public function store()
    {
        $data = $this->app->request()->data;

        $errors = $this->validate($data);
        if (!empty($errors)) {
            $this->app->render('customers/create.twig', ['errors' => $errors, 'data' => $data]);
            return;
        }

        $customer = new Customer($this->app->db());
        $customer->name = trim($data['name']);
        $customer->email = trim($data['email']);
        $customer->phone = trim($data['phone']);
        $customer->address = trim($data['address'] ?? '');
        $customer->city = trim($data['city'] ?? '');
        $customer->save();

        $this->app->redirect('/customers');
    }

    // Afficher les détails d'un client
    public function show($id)
    {
        $customerModel = new Customer($this->app->db());
        $customer = $customerModel->find($id);  // ← appel sur l'instance
        if (!$customer) {
            $this->app->halt(404, 'Client introuvable');
        }
        $this->app->render('customers/show.twig', ['customer' => $customer]);
    }

    // Formulaire de modification
    public function edit($id)
    {
        $customerModel = new Customer($this->app->db());
        $customer = $customerModel->find($id);  // ← appel sur l'instance
        if (!$customer) {
            $this->app->halt(404, 'Client introuvable');
        }
        $this->app->render('customers/edit.twig', ['customer' => $customer]);
    }

    // Mettre à jour un client
    public function update($id)
    {
        $customerModel = new Customer($this->app->db());
        $customer = $customerModel->find($id);  // ← appel sur l'instance
        if (!$customer) {
            $this->app->halt(404, 'Client introuvable');
        }

        $data = $this->app->request()->data;
        $errors = $this->validate($data);
        if (!empty($errors)) {
            $this->app->render('customers/edit.twig', ['errors' => $errors, 'customer' => $customer]);
            return;
        }

        $customer->name = trim($data['name']);
        $customer->email = trim($data['email']);
        $customer->phone = trim($data['phone']);
        $customer->address = trim($data['address'] ?? '');
        $customer->city = trim($data['city'] ?? '');
        $customer->save();

        $this->app->redirect('/customers');
    }

    // Supprimer un client
    public function delete($id)
    {
        $customerModel = new Customer($this->app->db());
        $customer = $customerModel->find($id);  // ← appel sur l'instance
        if (!$customer) {
            $this->app->halt(404, 'Client introuvable');
        }
        $customer->delete();
        $this->app->redirect('/customers');
    }

    // Validation côté serveur
    private function validate($data)
    {
        $errors = [];
        if (empty($data['name']) || strlen(trim($data['name'])) < 1 || strlen(trim($data['name'])) > 120) {
            $errors['name'] = 'Le nom doit contenir entre 1 et 120 caractères.';
        }
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email invalide.';
        }
        if (empty($data['phone']) || strlen(trim($data['phone'])) < 6 || strlen(trim($data['phone'])) > 20) {
            $errors['phone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        return $errors;
    }
}