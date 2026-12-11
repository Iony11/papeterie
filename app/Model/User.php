<?php
namespace App\Model;

use flight\ActiveRecord;

class User extends ActiveRecord
{
    protected array $relations = [];

    public function __construct($databaseConnection)
    {
        parent::__construct($databaseConnection, 'users');
    }
}