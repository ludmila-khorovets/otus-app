<?php

namespace Services\Admin;

use App\Interfaces\Repository\HallRepositoryInterface;
use App\Models\Hall;
use App\Services\Admin\HallService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HallServiceTest extends TestCase
{
    private HallRepositoryInterface $hallRepository;
    private HallService $hallService;

    public function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->hallRepository = $this->createMock(HallRepositoryInterface::class);
        $this->hallService = new HallService($this->hallRepository);
    }

    public function test_update_hall_without_image(): void
    {
        $hall = Hall::factory()->make();
        $data = [
            'name' => 'New Hall Name',
            'description' => 'New Hall Description',
        ];

        $this->hallRepository
            ->expects($this->once())
            ->method('update')
            ->with($hall, $data)
            ->willReturn(true);

        $result = $this->hallService->update($hall, $data);

        $this->assertTrue($result);
    }

    public function test_update_hall_with_image(): void
    {
        $oldImagePath = 'halls/old-image.png';
        $hall = Hall::factory()->make(['image' => $oldImagePath]);

        Storage::disk('public')->put($oldImagePath, 'old content');

        $newImage = UploadedFile::fake()->image('new-hall.png');
        $data = ['name' => 'Updated Hall', 'image' => $newImage];

        $this->hallRepository
            ->expects($this->once())
            ->method('update')
            ->with($hall, $this->arrayHasKey('image'))
            ->willReturn(true);

        $result = $this->hallService->update($hall, $data);

        $this->assertTrue($result);

        Storage::disk('public')->assertMissing($oldImagePath);
        Storage::disk('public')->assertExists('halls/' . $newImage->hashName());
    }

    public function test_delete_hall_without_active_bookings(): void
    {
        $hall = Hall::factory()->make(['image' => 'halls/old.jpg']);
        Storage::disk('public')->put('halls/old.jpg', 'content');

        $this->hallRepository
            ->expects($this->once())
            ->method('hasActiveBookingsHall')
            ->with($hall)
            ->willReturn(false);

        $this->hallRepository
            ->expects($this->once())
            ->method('delete')
            ->with($hall);

        $result = $this->hallService->delete($hall);

        $this->assertTrue($result);
        Storage::disk('public')->assertMissing('halls/old.jpg');
    }

    public function test_delete_hall_with_active_bookings(): void
    {
        $hall = Hall::factory()->make(['image' => 'halls/old.jpg']);
        Storage::disk('public')->put('halls/old.jpg', 'content');

        $this->hallRepository
            ->expects($this->once())
            ->method('hasActiveBookingsHall')
            ->with($hall)
            ->willReturn(true);

        $this->hallRepository
            ->expects($this->never())
            ->method('delete');

        $result = $this->hallService->delete($hall);

        $this->assertFalse($result);
        Storage::disk('public')->assertExists('halls/old.jpg');
    }

    public function test_store_hall_success(): void
    {
        $image = UploadedFile::fake()->create('hall.jpg', 100, 'image/jpeg');
        $data = ['name' => 'New Hall', 'image' => $image];

        $this->hallRepository
            ->expects($this->once())
            ->method('create')
            ->with($this->callback(function ($data) use ($image) {
                return $data['image'] === 'halls/' . $image->hashName();
            }))
            ->willReturn(Hall::factory()->make());

        $result = $this->hallService->store($data);

        $this->assertInstanceOf(Hall::class, $result);
        Storage::disk('public')->assertExists('halls/' . $image->hashName());
    }
}
