<?php

namespace App\Interfaces\Repository;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Collection;

interface EquipmentRepositoryInterface
{
    public function getAll();

    public function find(int $id) :?Equipment;

    public function getBookedQuantity(int $id, string $startAt, string $endAt) :?int;

    public function findMany(array $ids): Collection;
}
