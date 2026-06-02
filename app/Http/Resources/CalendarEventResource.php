<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CalendarEventResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isBooked = $this['type'] === 'booked';

        $color = $isBooked ? '#dc3545' : '#28a745';
        $title = $isBooked ? '🔴 ЗАНЯТО' : '🟢 СВОБОДНО';

        return [
            'id' => $this['type'] . '_' . $this['id'],
            'title' => $title,
            'start' => $this['start_at']->toISOString(),
            'end' => $this['end_at']->toISOString(),
            'backgroundColor' => $color,
            'borderColor' => $color,
            'textColor' => '#ffffff',
            'extendedProps' => [
                'status' => $this['type'],
                'date' => $this['start_at']->toDateString(),
                'time' => $this['start_at']->format('H:i'),
                'booking_status' => $isBooked ? $this['status']->value : null,
            ]
        ];
    }
}
