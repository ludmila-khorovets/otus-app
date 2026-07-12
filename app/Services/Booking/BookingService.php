<?php

namespace App\Services\Booking;

use App\DTO\BookingData;
use App\DTO\GetSlotsData;
use App\Enums\BookingStatus;
use App\Interfaces\Repository\BookingRepositoryInterface;
use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Models\Booking;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

readonly class BookingService
{
    private const string CACHE_EVENT_KEY = 'calendar_events_';

    public function __construct
    (
        private BookingRepositoryInterface   $bookingRepository,
        private EquipmentRepositoryInterface $equipmentRepository,
        private TimeSlotService              $timeSlotService,
        private PriceCalculationService      $priceCalculationService
    )
    {
    }

    public function create(BookingData $data, int $userId): Booking
    {

        $equipmentIds = array_keys($data->equipmentQuantity);
        $equipments = $this->equipmentRepository->findMany($equipmentIds)->keyBy('id');

        $equipmentAttachData = [];

        foreach ($data->equipmentQuantity as $equipmentId => $quantity) {

            $equipment = $equipments->get($equipmentId);

            if ($equipment) {
                $hours = $data->equipmentHours[$equipmentId] ?? $data->totalHours;

                if ($hours > $data->totalHours) {
                    $hours = $data->totalHours;
                }

                $equipmentAttachData[$equipmentId] = [
                    'quantity' => $quantity,
                    'hours' => $hours,
                    'price_per_hour' => $equipment->price_per_hour
                ];
            }
        }

        $booking = $this->createBookingRecord($data, $userId, $equipmentAttachData);

        $this->clearCalendarCache($booking->hall_id);

        return $booking;
    }

    private function createBookingRecord(BookingData $data, int $userId, array $equipmentAttachData): Booking
    {
        return $this->bookingRepository->createWithEquipment([
            'user_id' => $userId,
            'hall_id' => $data->hallId,
            'start_at' => $data->startAt,
            'end_at' => $data->endAt,
            'total_hours' => $data->totalHours,
            'status' => BookingStatus::PENDING,
            'total_price' => $this->priceCalculationService->calculate($data, $userId),
            'client_note' => $data->clientNote ?? '',
        ], $equipmentAttachData);
    }

    public function getPendingBookings(): Collection
    {
        return $this->bookingRepository->getPendingBookings();
    }

    public function statusUpdate(Booking $booking, BookingStatus $status): bool
    {
        $result = $this->bookingRepository->statusUpdate($booking, $status);

        if ($result) {
            $this->clearCalendarCache($booking->hall_id);
        }

        return $result;
    }

    public function getCalendarEvents(GetSlotsData $data): array
    {
        $cacheKey = $this->generateCacheKey($data);

        $ttl = config('cache.ttl.calendar', 86400);

        $bookingsArray = Cache::tags(['bookings', 'booking_hall_' . $data->hallId])->remember($cacheKey, $ttl, function () use ($data) {
            return $this->bookingRepository->getBookingsByHallInPeriod(
                $data->hallId,
                $data->start,
                $data->end
            )->toArray();
        });

        $bookings = Booking::hydrate($bookingsArray);

        $events = $this->getBookedEvents($bookings);
        $availableSlots = $this->timeSlotService->getAvailableSlots($data->start, $data->end, $bookings);

        return array_merge($events, $availableSlots);
    }

    private function getBookedEvents(Collection $bookings): array
    {
        $events = [];

        foreach ($bookings as $booking) {
            $events[] = [
                'type' => 'booked',
                'id' => $booking->id,
                'status' => $booking->status,
                'start_at' => $booking->start_at,
                'end_at' => $booking->end_at,
            ];
        }

        return $events;
    }

    private function generateCacheKey(GetSlotsData $data): string
    {
        return sprintf(
            '%s_hall_%d_from_%s_to_%s',
            self::CACHE_EVENT_KEY,
            $data->hallId,
            $data->start->format('Y-m-d'),
            $data->end->format('Y-m-d')
        );
    }

    private function clearCalendarCache(int $hallId): void
    {
        Cache::tags(['booking_hall_' . $hallId])->flush();
    }
}
