<?php

namespace App\Services\Booking;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

final class TimeSlotService
{
    private const array TIME_SLOTS = [
        '09:00', '10:00', '11:00', '12:00', '13:00', '14:00',
        '15:00', '16:00', '17:00', '18:00', '19:00', '20:00', '21:00'
    ];

    public function getAvailableSlots(
        CarbonInterface $startDate,
        CarbonInterface $endDate,
        Collection      $bookings,
    ): array
    {

        $slots = [];

        $now = now();

        $groupedBookings = $bookings->groupBy(function ($booking) {
            return Carbon::parse($booking->start_at)->toDateString();
        });

        $currentDate = $startDate->clone()->startOfDay();
        $endDateTime = $endDate->clone()->endOfDay();

        while ($currentDate <= $endDateTime) {
            $dateString = $currentDate->toDateString();

            $dayBookings = $groupedBookings->get($dateString, collect());

            foreach (self::TIME_SLOTS as $time) {
                $slotStart = Carbon::parse($dateString . ' ' . $time);
                $slotEnd = $slotStart->clone()->addHour();

                if ($this->isSlotAvailable($slotStart, $slotEnd, $dayBookings, $now)) {
                    $slots[] = $this->createSlotEvent($slotStart, $slotEnd);
                }
            }

            $currentDate->addDay();
        }

        return $slots;
    }

    private function isSlotAvailable(
        CarbonInterface $slotStart,
        CarbonInterface $slotEnd,
        Collection      $dayBookings,
        CarbonInterface $now
    ): bool
    {

        if ($slotStart < $now) {
            return false;
        }

        return !$dayBookings->contains(
            fn($booking) => $slotStart < $booking->end_at && $slotEnd > $booking->start_at
        );
    }

    private function createSlotEvent(Carbon $slotStart, Carbon $slotEnd): array
    {

        $deterministicId = $slotStart->format('YmdHi');

        return [
            'type' => 'available',
            'id' => $deterministicId,
            'status' => null,
            'start_at' => $slotStart,
            'end_at' => $slotEnd,
        ];
    }
}
