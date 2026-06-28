<?php

namespace Tests\Feature\Services\Booking;

use App\DTO\BookingData;
use App\DTO\GetSlotsData;
use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\Hall;
use App\Models\User;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class BookingServiceTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::spy();

        $this->service = $this->app->make(BookingService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_successfully_creates_booking_with_equipment_in_database(): void
    {
        $user = User::factory()->create(['personal_discount' => 10]);
        $hall = Hall::factory()->create([
            'id' => 10,
            'price_weekday' => 1000,
        ]);
        $category = EquipmentCategory::factory()->create();
        $equipment = Equipment::factory()->create([
            'id' => 5,
            'price_per_hour' => 100,
            'category_id' => $category->id
        ]);

        $bookingData = new BookingData(
            hallId: $hall->id,
            startAt: '2026-06-15 10:00:00',
            endAt: '2026-06-15 14:00:00',
            totalHours: 4,
            equipmentQuantity: [$equipment->id => 2],
            equipmentHours: [$equipment->id => 2]
        );

        $result = $this->service->create($bookingData, $user->id);

        $this->assertInstanceOf(Booking::class, $result);

        $this->assertDatabaseHas('bookings', [
            'id' => $result->id,
            'total_price' => 3780,
            'status' => BookingStatus::PENDING->value,
        ]);

        $this->assertDatabaseHas('bookings_equipment', [
            'booking_id' => $result->id,
            'equipment_id' => $equipment->id,
            'quantity' => 2,
            'hours' => 2,
        ]);

        Cache::shouldHaveReceived('tags')->with(['booking_hall_' . $hall->id])->once();
    }

    public function test_gets_pending_bookings_from_database(): void
    {
        $hall = Hall::factory()->create();
        $user = User::factory()->create();

        Booking::factory()->create(['hall_id' => $hall->id, 'user_id' => $user->id, 'status' => BookingStatus::PENDING]);
        Booking::factory()->create(['hall_id' => $hall->id, 'user_id' => $user->id, 'status' => BookingStatus::CONFIRMED]);

        $result = $this->service->getPendingBookings();

        $this->assertCount(1, $result);
        $this->assertEquals(BookingStatus::PENDING, $result->first()->status);
    }

    public function test_status_update_persists_in_database_and_clears_cache(): void
    {
        $hall = Hall::factory()->create();
        $user = User::factory()->create();
        $booking = Booking::factory()->create(['hall_id' => $hall->id, 'user_id' => $user->id, 'status' => BookingStatus::PENDING]);

        $result = $this->service->statusUpdate($booking, BookingStatus::CONFIRMED);

        $this->assertTrue($result);
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'status' => BookingStatus::CONFIRMED->value,
        ]);

        Cache::shouldHaveReceived('tags')->with(['booking_hall_' . $hall->id])->once();
    }

    public function test_get_calendar_events_saves_raw_arrays_to_cache_and_merges(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-06-15 09:00:00'));

        $hall = Hall::factory()->create(['id' => 10]);
        $user = User::factory()->create();

        Booking::factory()->create([
            'hall_id' => $hall->id,
            'user_id' => $user->id,
            'start_at' => '2026-06-15 12:00:00',
            'end_at' => '2026-06-15 14:00:00',
            'status' => BookingStatus::PENDING
        ]);

        $data = new GetSlotsData(
            hallId: $hall->id,
            start: Carbon::parse('2026-06-15'),
            end: Carbon::parse('2026-06-21')
        );

        $result = $this->service->getCalendarEvents($data);

        $this->assertNotEmpty($result);

        $hasBookedEvent = collect($result)->contains(fn($event) => $event['type'] === 'booked');
        $this->assertTrue($hasBookedEvent, 'Календарь должен содержать забронированный слот.');

        Cache::shouldHaveReceived('tags')
            ->with(['bookings', 'booking_hall_10'])
            ->once();
    }
}
