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

    public function __construct(SimplePdo $databaseConnection)
    {
        parent::__construct($databaseConnection, 'customers');
    }
}
