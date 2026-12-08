<?php 
namespace App\Model;  
use flight\ActiveRecord;

class Customer extends ActiveRecord 
{
    protected array $relations=[];
    public function __construct($databaseConection)
    {
        parent ::__construct($databaseConection, 'customers');
    }
}