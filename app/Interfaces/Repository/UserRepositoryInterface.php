<?php

namespace App\Interfaces\Repository;

use App\Models\User;

interface UserRepositoryInterface
{
    public function find(int $id): User;
}
