<?php 
namespace App\Model;  
use flight\ActiveRecord;
use flight\database\SimplePdo;

/**
 * @property int|null $id
 * @property string $name
 * @property string $email
 * @property string $phone
 * @property string|null $address
 * @property string|null $city
 * @property string|null $deleted_at
 * @property string|null $created_at
 * @property string|null $updated_at
 */
class Customer extends ActiveRecord 
{
    /** @var array<int,ActiveRecord> */
    protected array $relations = [];
    private SimplePdo $db;

    public function __construct(SimplePdo $databaseConnection)
    {
        $this->db = $databaseConnection;
        parent::__construct($databaseConnection, 'customers');
    }

    /** @return array<int,Customer> */
    public function listActive(?string $search = null, ?string $city = null, ?int $limit = null, int $offset = 0): array
    {
        $query = new self($this->db);
        $query->isNull('deleted_at');
        if ($search !== null && trim($search) !== '') {
            $query->like('name', '%' . trim($search) . '%');
        }
        if ($city !== null && trim($city) !== '') {
            $query->eq('city', trim($city));
        }
        $query->orderByColumn('id', 'DESC');
        if ($limit !== null) {
            $query->limit($limit);
            if ($offset > 0) {
                $query->offset($offset);
            }
        }

        $rows = $query->findAll();
        $customers = [];
        foreach ($rows as $row) {
            if ($row instanceof self) {
                $customers[] = $row;
            }
        }
        return $customers;
    }

    public function countActive(?string $search = null, ?string $city = null): int
    {
        $query = new self($this->db);
        $query->isNull('deleted_at');
        if ($search !== null && trim($search) !== '') {
            $query->like('name', '%' . trim($search) . '%');
        }
        if ($city !== null && trim($city) !== '') {
            $query->eq('city', trim($city));
        }
        return $query->count();
    }

    public function findActive(int $id): ?self
    {
        $customer = new self($this->db);
        $customer->isNull('deleted_at')->find($id);
        return $customer->isHydrated() ? $customer : null;
    }

    /** @param array<string,mixed> $data @return array<string,string> */
    public function validate(array $data): array
    {
        $errors = [];
        $name = trim((string) ($data['name'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));

        if ($name === '' || strlen($name) > 120) {
            $errors['name'] = 'Le nom doit contenir entre 1 et 120 caractères.';
        }
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Adresse e-mail invalide.';
        }
        if (strlen($phone) < 6 || strlen($phone) > 20) {
            $errors['phone'] = 'Le téléphone doit contenir entre 6 et 20 caractères.';
        }
        foreach (['address', 'city'] as $field) {
            if (strlen(trim((string) ($data[$field] ?? ''))) > 255) {
                $errors[$field] = 'Ce champ ne peut pas dépasser 255 caractères.';
            }
        }
        return $errors;
    }

    /** @param array<string,mixed> $data */
    public function createFromData(array $data): int
    {
        $customer = new self($this->db);
        $customer->name = trim((string) $data['name']);
        $customer->email = trim((string) $data['email']);
        $customer->phone = trim((string) $data['phone']);
        $customer->address = trim((string) ($data['address'] ?? ''));
        $customer->city = trim((string) ($data['city'] ?? ''));
        $customer->save();
        return (int) $customer->id;
    }

    /** @param array<string,mixed> $data */
    public function updateFromData(int $id, array $data): bool
    {
        $customer = $this->findActive($id);
        if ($customer === null) {
            return false;
        }
        $customer->name = trim((string) $data['name']);
        $customer->email = trim((string) $data['email']);
        $customer->phone = trim((string) $data['phone']);
        $customer->address = trim((string) ($data['address'] ?? ''));
        $customer->city = trim((string) ($data['city'] ?? ''));
        $customer->updated_at = date('Y-m-d H:i:s');
        $customer->save();
        return true;
    }

    public function softDelete(int $id, ?int $userId = null): bool
    {
        $customer = $this->findActive($id);
        if ($customer === null) {
            return false;
        }
        $customer->deleted_at = date('Y-m-d H:i:s');
        $customer->save();
        $this->db->insert('audit_logs', [
            'user_id' => $userId,
            'action' => 'soft_delete',
            'entity_type' => 'customers',
            'entity_id' => $id,
        ]);
        return true;
    }

    /** @return array<string,int|string|null> */
    public function toPublicArray(): array
    {
        return [
            'id' => (int) $this->id,
            'name' => (string) $this->name,
            'email' => (string) $this->email,
            'phone' => (string) $this->phone,
            'address' => $this->address === null ? null : (string) $this->address,
            'city' => $this->city === null ? null : (string) $this->city,
            'deleted_at' => $this->deleted_at === null ? null : (string) $this->deleted_at,
            'created_at' => $this->created_at === null ? null : (string) $this->created_at,
            'updated_at' => $this->updated_at === null ? null : (string) $this->updated_at,
        ];
    }
}
