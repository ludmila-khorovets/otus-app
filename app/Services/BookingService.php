<?php

namespace App\Services;

use App\DTO\BookingData;
use App\Enums\BookingStatus;
use App\Interfaces\Repository\BookingRepositoryInterface;
use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Collection;

readonly class BookingService
{
    public function __construct
    (
        private BookingRepositoryInterface   $bookingRepository,
        private EquipmentRepositoryInterface $equipmentRepository,
    )
    {
    }

    public function create(BookingData $data, int $userId): Booking
    {

        $booking = $this->bookingRepository->create([
            'user_id' => $userId,
            'hall_id' => $data->hallId,
            'start_at' => $data->startAt,
            'end_at' => $data->endAt,
            'total_hours' => $data->totalHours,
            'status' => BookingStatus::PENDING,
            'total_price' => 1000, // пока заглушка
            'client_note' => $data->clientNote ?? '',
        ]);

        if (!empty($data->equipment)) {
            $attachData = [];
            foreach ($data->equipment as $equipmentId => $quantity) {
                $equipment = $this->equipmentRepository->find($equipmentId);
                if ($equipment) {
                    $attachData[$equipmentId] = [
                        'quantity' => $quantity,
                        'hours' => $data->totalHours,
                        'price_per_hour' => $equipment->price_per_hour
                    ];
                }
            }

            $booking->equipment()->attach($attachData);
        }

        return $booking;
    }

    public function getPendingBookings(): Collection
    {
        return $this->bookingRepository->getPendingBookings();
    }

    public function statusUpdate($booking, BookingStatus $status): bool
    {
        return $this->bookingRepository->statusUpdate($booking, $status);
    }
}
