<?php

namespace App\Http\Controllers;

use App\DTO\BookingData;
use App\DTO\GetSlotsData;
use App\Enums\BookingStatus;
use App\Http\Requests\GetBookedSlotsRequest;
use App\Http\Requests\StoreBookingsRequest;
use App\Http\Resources\CalendarEventResource;
use App\Models\Booking;
use App\Repositories\EquipmentRepository;
use App\Repositories\HallRepository;
use App\Services\Booking\BookingService;
use Illuminate\Support\Facades\Gate;

class BookingController extends Controller
{
    public function __construct(
        private readonly HallRepository      $hallRepository,
        private readonly EquipmentRepository $equipmentRepository,
        private readonly BookingService      $bookingService,
    )
    {
    }

    public function index()
    {
        $halls = $this->hallRepository->getAll(true);
        $categories = $this->equipmentRepository->getAll();

        return view('bookings.index', compact('halls', 'categories'));
    }

    public function store(StoreBookingsRequest $request)
    {
        $dto = BookingData::fromRequest($request->validated());

        $this->bookingService->create($dto, auth()->id());

        return redirect()
            ->route('home')
            ->with('success', 'Тестовая бронь успешно записана в базу данных!');
    }

    public function cancel(Booking $booking)
    {

        Gate::authorize('delete', $booking);

        if (!$this->bookingService->statusUpdate($booking, BookingStatus::CANCELLED)) {
            return back()->with('error', 'Ошибка при отмене бронирования.');
        }

        return back()->with('success', 'Бронировнаие успешно отменено.');
    }

    public function getBookingSlots(GetBookedSlotsRequest $request)
    {

        $dto = GetSlotsData::fromRequest($request->validated());

        $events = $this->bookingService->getCalendarEvents($dto);

        return response()->json(CalendarEventResource::collection($events));
    }
}
