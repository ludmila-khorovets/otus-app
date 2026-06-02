<?php

namespace App\Services\Booking;

use App\DTO\BookingData;
use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Interfaces\Repository\HallRepositoryInterface;
use App\Interfaces\Repository\UserRepositoryInterface;
use Carbon\Carbon;

readonly class PriceCalculationService
{
    private const float DURATION_DISCOUNT_RATE = 0.95;
    private const int DURATION_DISCOUNT_HOURS = 4;

    public function __construct(
        private HallRepositoryInterface      $hallRepository,
        private EquipmentRepositoryInterface $equipmentRepository,
        private UserRepositoryInterface      $userRepository,
    )
    {
    }

    public function calculate(BookingData $data, int $userId): int
    {
        $date = Carbon::parse($data->startAt);
        $hall = $this->hallRepository->findOrFail($data->hallId);

        $hallPrice = $date->isWeekend() ? $hall->price_weekend : $hall->price_weekday;
        $total = $hallPrice * $data->totalHours;

        if ($data->totalHours >= self::DURATION_DISCOUNT_HOURS) {
            $total *= self::DURATION_DISCOUNT_RATE;
        }

        $equipmentIds = array_keys($data->equipmentQuantity);

        $equipments = $this->equipmentRepository->findMany($equipmentIds)->keyBy('id');

        foreach ($data->equipmentQuantity as $equipmentId => $quantity) {
            $equipment = $equipments->get($equipmentId);

            if ($equipment) {
                $hours = $data->equipmentHours[$equipmentId] ?? $data->totalHours;
                $total += $equipment->price_per_hour * $quantity * min($hours, $data->totalHours);
            }
        }

        $user = $this->userRepository->find($userId);
        if ($user && $user->personal_discount) {
            $total *= (100 - $user->personal_discount) / 100;
        }

        return (int)round($total);
    }
}
