<?php

namespace Tests\Feature\Commands;

use App\Models\Hall;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheCalendarWarmUpTest extends TestCase
{
    use RefreshDatabase;

    private BookingService $bookingServiceMock;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::spy();

        Carbon::setTestNow(Carbon::parse('2026-06-15 12:00:00'));

        $this->bookingServiceMock = $this->createMock(BookingService::class);
        $this->app->instance(BookingService::class, $this->bookingServiceMock);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_automatically_warms_up_all_halls_when_enter_pressed(): void
    {
        $hall1 = Hall::factory()->create();
        $hall2 = Hall::factory()->create();

        $this->bookingServiceMock->expects($this->exactly(2))
            ->method('getCalendarEvents')
            ->with($this->callback(fn($dto) => in_array($dto->hallId, [$hall1->id, $hall2->id])));

        $this->artisan('app:cache-calendar-warm-up')
            ->expectsQuestion('Введите ID залов через пробел для прогрева или нажмите [Enter], чтобы прогреть ВСЕ залы', '')
            ->expectsOutput('Выбран прогрев всех залов фотостудии.')
            ->expectsOutput('Прогрев кэша успешно завершен.')
            ->assertExitCode(0);
    }

    public function test_warms_up_specific_halls_passed_as_arguments(): void
    {
        $hall1 = Hall::factory()->create();
        $hall2 = Hall::factory()->create();
        $hall3 = Hall::factory()->create();

        $this->bookingServiceMock->expects($this->exactly(2))
            ->method('getCalendarEvents')
            ->with($this->callback(function ($dto) use ($hall1, $hall2, $hall3) {
                return in_array($dto->hallId, [$hall1->id, $hall2->id])
                    && $dto->hallId !== $hall3->id;
            }));

        $this->artisan('app:cache-calendar-warm-up', ['hallIds' => [$hall1->id, $hall2->id]])
            ->expectsOutput('Прогрев кэша успешно завершен.')
            ->assertExitCode(0);
    }

    public function test_warms_up_specific_halls_passed_via_interactive_input(): void
    {
        $hall1 = Hall::factory()->create();
        $hall2 = Hall::factory()->create();

        $this->bookingServiceMock->expects($this->exactly(2))
            ->method('getCalendarEvents')
            ->with($this->callback(fn($dto) => in_array($dto->hallId, [$hall1->id, $hall2->id])));

        $inputString = $hall1->id . ' ' . $hall2->id;

        $this->artisan('app:cache-calendar-warm-up')
            ->expectsQuestion('Введите ID залов через пробел для прогрева или нажмите [Enter], чтобы прогреть ВСЕ залы', $inputString)
            ->expectsOutput('Прогрев кэша успешно завершен.')
            ->assertExitCode(0);
    }

    public function test_returns_failure_if_one_of_provided_hall_ids_does_not_exist(): void
    {
        $hall = Hall::factory()->create();

        $this->bookingServiceMock->expects($this->never())->method('getCalendarEvents');

        $invalidId = $hall->id + 99;

        $this->artisan('app:cache-calendar-warm-up', ['hallIds' => [$invalidId]])
            ->assertExitCode(1);
    }

    public function test_returns_success_if_no_halls_in_database_to_warm_up(): void
    {
        $this->bookingServiceMock->expects($this->never())->method('getCalendarEvents');

        $this->artisan('app:cache-calendar-warm-up')
            ->expectsQuestion('Введите ID залов через пробел для прогрева или нажмите [Enter], чтобы прогреть ВСЕ залы', '')
            ->expectsOutput('Выбран прогрев всех залов фотостудии.')
            ->expectsOutput('В базе данных пока нет залов для прогрева кэша.')
            ->assertExitCode(0);
    }

    public function test_flushes_cache_tags_when_force_option_passed(): void
    {
        $hall = Hall::factory()->create();

        $this->artisan('app:cache-calendar-warm-up', ['hallIds' => [$hall->id], '--force' => true])
            ->expectsOutput('Старый кэш успешно сброшен.')
            ->assertExitCode(0);

        Cache::shouldHaveReceived('tags')
            ->with(['bookings'])
            ->once();
    }

    public function test_loops_through_multiple_weeks_when_next_weeks_option_provided(): void
    {
        $hall = Hall::factory()->create();

        $this->bookingServiceMock->expects($this->exactly(3))
            ->method('getCalendarEvents')
            ->with($this->callback(fn($dto) => $dto->hallId === $hall->id));

        $this->artisan('app:cache-calendar-warm-up', ['hallIds' => [$hall->id], '--next-weeks' => 2])
            ->assertExitCode(0);
    }
}
