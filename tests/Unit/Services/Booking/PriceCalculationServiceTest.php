<?php

namespace Tests\Unit\Services\Booking;

use App\DTO\BookingData;
use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Interfaces\Repository\HallRepositoryInterface;
use App\Interfaces\Repository\UserRepositoryInterface;
use App\Models\Equipment;
use App\Models\EquipmentCategory;
use App\Models\Hall;
use App\Models\User;
use App\Services\Booking\PriceCalculationService;
use Illuminate\Database\Eloquent\Collection;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PriceCalculationServiceTest extends TestCase
{
    private HallRepositoryInterface $hallRepository;
    private EquipmentRepositoryInterface $equipmentRepository;
    private UserRepositoryInterface $userRepository;
    private PriceCalculationService $priceService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->hallRepository = $this->createMock(HallRepositoryInterface::class);
        $this->equipmentRepository = $this->createMock(EquipmentRepositoryInterface::class);
        $this->userRepository = $this->createMock(UserRepositoryInterface::class);

        $this->priceService = new PriceCalculationService(
            $this->hallRepository,
            $this->equipmentRepository,
            $this->userRepository
        );
    }

    #[DataProvider('basicAndDurationPriceProvider')]
    public function test_calculate_base_and_duration_discount_prices(
        string $startAt,
        int    $totalHours,
        int    $expectedPrice
    ): void
    {
        $hall = Hall::factory()->make([
            'id' => 1,
            'price_weekday' => 1000,
            'price_weekend' => 1500,
        ]);

        $bookingData = $this->createBookingDataDto([
            'hallId' => $hall->id,
            'startAt' => $startAt,
            'totalHours' => $totalHours,
        ]);

        $userWithoutDiscount = User::factory()->make(['personal_discount' => null]);

        $this->hallRepository->method('findOrFail')->with($hall->id)->willReturn($hall);
        $this->equipmentRepository->method('findMany')->willReturn(new Collection());
        $this->userRepository->method('find')->willReturn($userWithoutDiscount);

        $this->assertEquals($expectedPrice, $this->priceService->calculate($bookingData, 1));
    }

    public static function basicAndDurationPriceProvider(): array
    {
        return [
            'Будний день, без скидки (12:00)' => [
                'startAt' => '2026-06-24 12:00:00',
                'totalHours' => 2,
                'expectedPrice' => 2000,
            ],
            'Выходной день, без скидки (15:00)' => [
                'startAt' => '2026-06-27 15:00:00',
                'totalHours' => 2,
                'expectedPrice' => 3000,
            ],
            '3 часа в будни (скидки еще нет)' => [
                'startAt' => '2026-06-24 09:00:00',
                'totalHours' => 3,
                'expectedPrice' => 3000,
            ],
            '4 часа в будни (ровно порог, скидка 5%)' => [
                'startAt' => '2026-06-24 18:00:00',
                'totalHours' => 4,
                'expectedPrice' => 3800,
            ],
        ];
    }

    public function test_calculate_limits_equipment_hours_by_total_hours(): void
    {
        $hall = Hall::factory()->make(['id' => 1, 'price_weekday' => 1000]);
        $category = EquipmentCategory::factory()->make(['id' => 1]);
        $equipment = Equipment::factory()->make(['id' => 10, 'price_per_hour' => 100, 'category_id' => $category]);

        $bookingData = $this->createBookingDataDto([
            'hallId' => $hall->id,
            'startAt' => '2026-06-24 12:00:00',
            'totalHours' => 2,
            'equipmentQuantity' => [10 => 1],
            'equipmentHours' => [10 => 5]
        ]);

        $this->hallRepository->method('findOrFail')->willReturn($hall);
        $this->equipmentRepository->method('findMany')->willReturn(new Collection([10 => $equipment]));
        $this->userRepository->method('find')->willReturn(User::factory()->make(['personal_discount' => null]));

        $this->assertEquals(2200, $this->priceService->calculate($bookingData, 1));
    }

    public function test_calculate_with_equipment_default_hours(): void
    {
        $hall = Hall::factory()->make(['id' => 1, 'price_weekday' => 1000]);
        $category = EquipmentCategory::factory()->make(['id' => 1]);
        $equipment = Equipment::factory()->make(['id' => 10, 'price_per_hour' => 100, 'category_id' => $category]);

        $bookingData = $this->createBookingDataDto([
            'hallId' => $hall->id,
            'startAt' => '2026-06-24 12:00:00',
            'totalHours' => 2,
            'equipmentQuantity' => [10 => 2],
            'equipmentHours' => []
        ]);

        $this->hallRepository->method('findOrFail')->willReturn($hall);
        $this->equipmentRepository->method('findMany')->willReturn(new Collection([10 => $equipment]));
        $this->userRepository->method('find')->willReturn(User::factory()->make(['personal_discount' => null]));

        $this->assertEquals(2400, $this->priceService->calculate($bookingData, 1));
    }

    public function test_calculate_applies_user_personal_discount(): void
    {
        $hall = Hall::factory()->make(['id' => 1, 'price_weekday' => 1000]);
        $user = User::factory()->make(['id' => 5, 'personal_discount' => 10]);

        $bookingData = $this->createBookingDataDto([
            'hallId' => $hall->id,
            'startAt' => '2026-06-24 12:00:00',
            'totalHours' => 2,
        ]);

        $this->hallRepository->method('findOrFail')->willReturn($hall);
        $this->equipmentRepository->method('findMany')->willReturn(new Collection());
        $this->userRepository->expects($this->once())->method('find')->with($user->id)->willReturn($user);

        $this->assertEquals(1800, $this->priceService->calculate($bookingData, $user->id));
    }

    public function test_calculate_complex_discounts_with_rounding(): void
    {
        $hall = Hall::factory()->make(['id' => 1, 'price_weekday' => 1235]);
        $user = User::factory()->make(['id' => 5, 'personal_discount' => 7]);

        $bookingData = $this->createBookingDataDto([
            'hallId' => $hall->id,
            'startAt' => '2026-06-24 12:00:00',
            'totalHours' => 5,
        ]);

        $this->hallRepository->method('findOrFail')->willReturn($hall);
        $this->equipmentRepository->method('findMany')->willReturn(new Collection());
        $this->userRepository->method('find')->willReturn($user);

        $this->assertEquals(5456, $this->priceService->calculate($bookingData, $user->id));
    }

    private function createBookingDataDto(array $params): BookingData
    {
        return new BookingData(
            hallId: $params['hallId'],
            startAt: $params['startAt'],
            endAt: $params['endAt'] ?? '2026-06-24 14:00:00',
            totalHours: $params['totalHours'],
            equipmentQuantity: $params['equipmentQuantity'] ?? [],
            equipmentHours: $params['equipmentHours'] ?? [],
            clientNote: $params['clientNote'] ?? null
        );
    }
}
