<?php

namespace App\Providers;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Gate;
use App\Models\Goal;
use App\Models\Reservation;
use App\Models\Ride;
use App\Models\User;
use App\Policies\GoalPolicy;
use App\Policies\ReservationPolicy;
use App\Policies\RidePolicy;
use App\Policies\UserPolicy;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Schema::defaultStringLength(191);
        Gate::policy(Goal::class, GoalPolicy::class);
        Gate::policy(Reservation::class, ReservationPolicy::class);
        Gate::policy(Ride::class, RidePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(\App\Models\RentalShop::class, \App\Policies\RentalShopPolicy::class);
        Gate::policy(\App\Models\RentalBike::class, \App\Policies\RentalBikePolicy::class);
    }
}
