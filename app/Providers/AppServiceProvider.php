<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Interfaces\Repository\BookingRepositoryInterface;
use App\Interfaces\Repository\CommentRepositoryInterface;
use App\Interfaces\Repository\EquipmentRepositoryInterface;
use App\Interfaces\Repository\HallRepositoryInterface;
use App\Interfaces\Repository\UserRepositoryInterface;
use App\Models\Booking;
use App\Models\Comment;
use App\Models\User;
use App\Policies\BookingPolicy;
use App\Policies\CommentPolicy;
use App\Repositories\BookingRepository;
use App\Repositories\CommentRepository;
use App\Repositories\EquipmentRepository;
use App\Repositories\HallRepository;
use App\Repositories\UserRepository;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HallRepositoryInterface::class, HallRepository::class);
        $this->app->bind(BookingRepositoryInterface::class, BookingRepository::class);
        $this->app->bind(EquipmentRepositoryInterface::class, EquipmentRepository::class);
        $this->app->bind(CommentRepositoryInterface::class, CommentRepository::class);
        $this->app->bind(UserRepositoryInterface::class, UserRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Model::preventLazyLoading(!$this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(!$this->app->isProduction());

        Gate::define('admin-panel', function (User $user) {
            return $user->role === UserRole::ADMIN;
        });

        Gate::policy(Comment::class, CommentPolicy::class);
        Gate::policy(Booking::class, BookingPolicy::class);
    }
}
