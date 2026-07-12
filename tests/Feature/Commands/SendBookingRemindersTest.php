<?php

namespace Tests\Feature\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Hall;
use App\Models\User;
use App\Notifications\BookingConfirmed;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendBookingRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();

        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_successfully_sends_reminders_exactly_24_hours_before(): void
    {
        $hall = Hall::factory()->create();
        $userToRemind = User::factory()->create(['email' => 'client@example.com']);

        $booking = Booking::factory()->create([
            'hall_id' => $hall->id,
            'user_id' => $userToRemind->id,
            'status' => BookingStatus::CONFIRMED,
            'start_at' => '2026-06-16 12:30:00',
            'end_at' => '2026-06-16 14:30:00',
        ]);

        $this->artisan('app:send-booking-reminders')
            ->expectsOutput('Все напоминания успешно отправлены.')
            ->assertExitCode(0);

        Notification::assertSentTo(
            $userToRemind,
            BookingConfirmed::class,
            function (BookingConfirmed $notification) use ($booking) {
                return $notification->booking->id === $booking->id;
            }
        );
    }

    public function test_does_not_send_reminders_for_unconfirmed_or_out_of_time_bookings(): void
    {
        $hall = Hall::factory()->create();
        $user = User::factory()->create(['email' => 'test@example.com']);

        Booking::factory()->create([
            'hall_id' => $hall->id,
            'user_id' => $user->id,
            'status' => BookingStatus::PENDING,
            'start_at' => '2026-06-16 12:30:00',
        ]);

        Booking::factory()->create([
            'hall_id' => $hall->id,
            'user_id' => $user->id,
            'status' => BookingStatus::CONFIRMED,
            'start_at' => '2026-06-16 14:30:00',
        ]);

        $this->artisan('app:send-booking-reminders')
            ->expectsOutput('Нет подтвержденных бронирований для напоминания на этот час.')
            ->assertExitCode(0);

        Notification::assertNothingSent();
    }

    public function test_sends_reminders_with_custom_hours_argument(): void
    {
        $hall = Hall::factory()->create();
        $user = User::factory()->create(['email' => 'fast@example.com']);

        Booking::factory()->create([
            'hall_id' => $hall->id,
            'user_id' => $user->id,
            'status' => BookingStatus::CONFIRMED,
            'start_at' => '2026-06-15 14:15:00',
        ]);

        $this->artisan('app:send-booking-reminders', ['hours' => 2])
            ->expectsOutput('Все напоминания успешно отправлены.')
            ->assertExitCode(0);

        Notification::assertSentTo($user, BookingConfirmed::class);
    }

    public function test_returns_failure_if_hours_argument_is_invalid(): void
    {
        Log::shouldReceive('error')
            ->once()
            ->with('Количество часов должно быть больше 0.');

        $this->artisan('app:send-booking-reminders', ['hours' => 0])
            ->assertExitCode(1);

        Notification::assertNothingSent();
    }
}
