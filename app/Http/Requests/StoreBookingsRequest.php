<?php

namespace App\Http\Requests;

use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Interfaces\Repository\HallRepositoryInterface;
use App\Rules\EquipmentAvailable;
use App\Rules\HallAvailable;
use Carbon\Carbon;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        if ($this->filled('selected_slots')) {
            $selectedSlots = json_decode($this->input('selected_slots'), true);

            if (!empty($selectedSlots)) {
                $firstSlot = $selectedSlots[0];
                $lastSlot = $selectedSlots[count($selectedSlots) - 1];

                $startAt = Carbon::parse($firstSlot['date'] . ' ' . $firstSlot['time']);
                $endAt = Carbon::parse($lastSlot['date'] . ' ' . $lastSlot['time'])->addHour();
                $duration = count($selectedSlots);

                $this->merge([
                    'start_at' => $startAt->toDateTimeString(),
                    'end_at' => $endAt->toDateTimeString(),
                    'total_hours' => $duration,
                ]);
            }
        }

        $equipmentQty = $this->input('equipment_qty', []);
        $equipmentHours = $this->input('equipment_hours', []);
        $duration = $this->input('total_hours', 1);

        $filteredQty = array_filter($equipmentQty, fn($q) => $q > 0);

        $filteredHours = [];
        foreach ($filteredQty as $id => $qty) {
            $hours = !empty($equipmentHours[$id]) ? (int)$equipmentHours[$id] : $duration;
            $filteredHours[$id] = min($hours, $duration);
        }

        $this->merge([
            'equipment_qty' => $filteredQty,
            'equipment_hours' => $filteredHours,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(
        HallRepositoryInterface      $hallRepository,
        EquipmentRepositoryInterface $equipmentRepository,
    ): array {
        $duration = (int)$this->input('total_hours', 1);

        return [
            'hall_id' => [
                'required',
                'integer',
                'exists:halls,id',
                new HallAvailable($hallRepository)
            ],
            'selected_slots' => 'required|string|json',
            'total_hours' => 'required|integer|between:1,12',
            'start_at' => 'required|date|after_or_equal:today',
            'end_at' => 'required|date|after:start_at',
            'phone' => 'required|string|max:50',
            'client_name' => 'required|string|max:25',
            'equipment_qty' => 'nullable|array',
            'equipment_qty.*' => [
                'integer',
                'min:0',
                new EquipmentAvailable($equipmentRepository)
            ],
            'equipment_hours' => 'nullable|array',
            'equipment_hours.*' => [
                'integer',
                'min:0',
                'max:' . $duration
            ],
        ];
    }
}
