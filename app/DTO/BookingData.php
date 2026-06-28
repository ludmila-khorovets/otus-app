<?php

namespace App\DTO;

readonly class BookingData
{
    public function __construct(
        public int     $hallId,
        public string  $startAt,
        public string  $endAt,
        public int     $totalHours,
        public array   $equipmentQuantity = [],
        public array   $equipmentHours = [],
        public ?string $clientNote = null,
    )
    {
    }

    public static function fromRequest(array $validated): self
    {
        return new self(
            hallId: $validated['hall_id'],
            startAt: $validated['start_at'],
            endAt: $validated['end_at'],
            totalHours: $validated['total_hours'],
            equipmentQuantity: $validated['equipment_qty'] ?? [],
            equipmentHours: $validated['equipment_hours'] ?? [],
            clientNote: $validated['client_note'] ?? null,
        );
    }
}
