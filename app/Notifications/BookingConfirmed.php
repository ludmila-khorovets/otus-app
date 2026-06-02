<?php

namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public Booking $booking
    )
    {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Напоминание о бронировании зала в фотостудии LUNA!')
            ->greeting("Здравствуйте, {$notifiable->name}!")
            ->line("Напоминаем вам, что завтра вас ждут в нашей фотостудии.")
            ->line("Забронированный зал: {$this->booking->hall->name}")
            ->line("Время начала съемки: {$this->booking->start_at->format('d.m.Y H:i')}")
            ->line("Итоговая стоимость аренды: {$this->booking->total_price} руб.")
            ->line('Пожалуйста, не опаздывайте. Желаем вам отличной съемки!')
            ->salutation('С уважением, команда фотостудии!');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            //
        ];
    }
}
