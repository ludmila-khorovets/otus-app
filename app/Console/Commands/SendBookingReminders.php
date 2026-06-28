<?php

namespace App\Console\Commands;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Notifications\BookingConfirmed;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature("app:send-booking-reminders
                            {hours=24 : Number of hours before the start of the booking }
")]
#[Description('Send reminders about booked events')]
class SendBookingReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $hours = $this->argument('hours');

        if ($hours <= 0) {
            Log::error("Количество часов должно быть больше 0.");
            return Command::FAILURE;
        }

        $time = now()->addHours((int)$hours);

        $timeStart = $time->clone()->startOfHour();
        $timeEnd = $time->clone()->endOfHour();

        $bookings = Booking::whereBetween('start_at', [$timeStart, $timeEnd])
            ->where('status', BookingStatus::CONFIRMED)
            ->with(['user', 'hall'])->get();

        if ($bookings->isEmpty()) {
            $this->info('Нет подтвержденных бронирований для напоминания на этот час.');
            return Command::SUCCESS;
        }

        $this->withProgressBar($bookings, function (Booking $booking) {

            $user = $booking->user;

            if ($user && $user->email) {
                $user->notify(new BookingConfirmed($booking));
            }
        });

        $this->newLine();

        $this->info('Все напоминания успешно отправлены.');

        return Command::SUCCESS;
    }
}
