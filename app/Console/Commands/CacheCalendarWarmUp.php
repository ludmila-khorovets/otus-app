<?php

namespace App\Console\Commands;

use App\DTO\GetSlotsData;
use App\Models\Hall;
use App\Services\Booking\BookingService;
use Carbon\Carbon;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

#[Signature("app:cache-calendar-warm-up
                            {hallIds?* : Hall ids}
                            {--w|next-weeks=0 }
                            {--f|force : Flush all }
                        ")]
#[Description('Cache calendar warming')]
class CacheCalendarWarmUp extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(BookingService $bookingService)
    {
        $hallIds = $this->argument('hallIds');
        $isManualInput = !empty($hallIds);

        if (empty($hallIds)) {

            $answer = $this->ask('Введите ID залов через пробел для прогрева или нажмите [Enter], чтобы прогреть ВСЕ залы');

            if (empty($answer)) {

                $this->comment('Выбран прогрев всех залов фотостудии.');
                $this->newLine();

                $hallIds = Hall::pluck('id')->toArray();

                if (empty($hallIds)) {
                    $this->warn('В базе данных пока нет залов для прогрева кэша.');
                    return Command::SUCCESS;
                }
            } else {
                $hallIds = array_filter(explode(' ', trim($answer)));
                $isManualInput = true;
            }
        }

        if ($isManualInput) {
            $existingHallsCount = Hall::whereIn('id', $hallIds)->count();

            if ($existingHallsCount !== count($hallIds)) {
                $this->error('Один или несколько введенных ID залов не существуют в базе данных.');
                return Command::FAILURE;
            }
        }

        $force = $this->option('force');

        if ($force) {
            Cache::tags(['bookings'])->flush();
            $this->warn('Старый кэш успешно сброшен.');
            $this->newLine();
        }

        $nextWeeks = (int)($this->option('next-weeks') ?? 0);

        $this->withProgressBar($hallIds, function ($id) use ($bookingService, $nextWeeks) {

            for ($week = 0; $week <= $nextWeeks; $week++) {

                $startOfWeek = Carbon::parse(now()->addWeeks($week)->startOfWeek());
                $endOfWeek = Carbon::parse(now()->addWeeks($week)->endOfWeek());

                $dto = new GetSlotsData(
                    hallId: (int)$id,
                    start: $startOfWeek,
                    end: $endOfWeek
                );

                $bookingService->getCalendarEvents($dto);
            }
        });

        $this->newLine();
        $this->info('Прогрев кэша успешно завершен.');

        return Command::SUCCESS;
    }
}
