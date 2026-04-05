<?php

namespace App\Models;

use Core\Model;

class User extends Model
{
    protected static string $table      = 'users';
    protected static string $primaryKey = 'id';
}
