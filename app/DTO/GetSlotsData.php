<?php

namespace App\DTO;

use Carbon\Carbon;
use Carbon\CarbonInterface;

class GetSlotsData
{
    public function __construct(
        public int             $hallId,
        public CarbonInterface $start,
        public CarbonInterface $end,
    )
    {
    }

    public static function fromRequest(array $validated): self
    {
        return new self(
            hallId: $validated['hall_id'],
            start: Carbon::parse($validated['start']),
            end: Carbon::parse($validated['end']),
        );
    }
}
