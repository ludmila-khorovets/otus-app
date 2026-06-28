<?php

namespace Policies;

use App\Models\Booking;
use App\Models\User;
use App\Policies\BookingPolicy;
use Tests\TestCase;

class BookingPolicyTest extends TestCase
{
    public function test_user_can_delete_booking(): void
    {
        $user = User::factory()->make([
            'id' => 10,
        ]);

        $booking = Booking::factory()->make([
            'user_id' => 10,
            'hall_id' => 1
        ]);

        $policy = new BookingPolicy();

        $this->assertTrue($policy->delete($user, $booking));
    }

    public function test_user_cannot_delete_others_booking(): void
    {
        $owner = User::factory()->make([
            'id' => 10,
        ]);

        $booking = Booking::factory()->make([
            'user_id' => $owner->id,
            'hall_id' => 1
        ]);

        $otherUser = User::factory()->make([
            'id' => 11,
        ]);

        $policy = new BookingPolicy();

        $this->assertFalse($policy->delete($otherUser, $booking));
    }
}
