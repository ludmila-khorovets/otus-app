<?php

namespace Policies;

use App\Enums\UserRole;
use App\Models\Comment;
use App\Models\User;
use App\Policies\CommentPolicy;
use Tests\TestCase;

class CommentPolicyTest extends TestCase
{
    public function test_user_can_delete_their_own_comment(): void
    {
        $user = User::factory()->make([
            'id' => 10,
            'role' => UserRole::CLIENT
        ]);

        $comment = Comment::factory()->make([
            'user_id' => 10
        ]);

        $policy = new CommentPolicy();

        $this->assertTrue($policy->delete($user, $comment));
    }

    public function test_user_cannot_delete_others_comment_without_admin_permission(): void
    {
        $owner = User::factory()->make([
            'id' => 10,
            'role' => UserRole::CLIENT
        ]);

        $comment = Comment::factory()->make([
            'user_id' => $owner->id
        ]);

        $otherUser = User::factory()->make([
            'id' => 11,
            'role' => UserRole::CLIENT
        ]);

        $policy = new CommentPolicy();

        $this->assertFalse($policy->delete($otherUser, $comment));
    }

    public function test_user_cannot_delete_others_comment_with_admin_permission(): void
    {
        $owner = User::factory()->make([
            'id' => 10,
            'role' => UserRole::CLIENT
        ]);

        $comment = Comment::factory()->make([
            'user_id' => $owner->id
        ]);

        $otherUser = User::factory()->make([
            'id' => 11,
            'role' => UserRole::ADMIN
        ]);

        $policy = new CommentPolicy();

        $this->assertTrue($policy->delete($otherUser, $comment));
    }
}
