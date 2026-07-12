<?php

namespace Services\Booking;

use App\Services\Booking\TimeSlotService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Tests\TestCase;

class TimeSlotServiceTest extends TestCase
{
    private TimeSlotService $timeSlotService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->timeSlotService = new TimeSlotService();
    }

    public function test_get_available_slots_only_in_future_success()
    {
        Carbon::setTestNow(Carbon::parse('2024-01-15 10:30'));

        $startDate = Carbon::parse('2024-01-15');
        $endDate = Carbon::parse('2024-01-15');
        $bookings = new Collection();

        $slots = $this->timeSlotService->getAvailableSlots($startDate, $endDate, $bookings);

        $this->assertCount(11, $slots);

        $firstSlot = $slots[0];
        $this->assertEquals('available', $firstSlot['type']);
        $this->assertEquals('11:00', $firstSlot['start_at']->format('H:i'));

        Carbon::setTestNow();
    }

    public function test_get_available_slots_in_past_empty(): void
    {
        Carbon::setTestNow(Carbon::parse('2024-01-15 22:00'));

        $startDate = Carbon::parse('2024-01-15');
        $endDate = Carbon::parse('2024-01-15');
        $bookings = new Collection();

        $slots = $this->timeSlotService->getAvailableSlots($startDate, $endDate, $bookings);

        $this->assertEmpty($slots);

        Carbon::setTestNow();
    }
}
