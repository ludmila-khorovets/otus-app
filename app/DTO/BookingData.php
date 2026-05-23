<?php

namespace App\DTO;

readonly class BookingData
{
    public function __construct(
        public int $hallId,
        public string $startAt,
        public string $endAt,
        public int $totalHours,
        public array $equipment = [],
        public ?string $clientNote = null,
    ) {}

    public static function fromRequest(array $validated): self
    {
        return new self(
            hallId: $validated['hall_id'],
            startAt: $validated['start_at'],
            endAt: $validated['end_at'],
            totalHours: $validated['total_hours'],
            equipment: $validated['equipment'] ?? [],
            clientNote: $validated['client_note'] ?? null,
        );
    }
}
