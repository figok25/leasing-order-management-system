<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\User;
use App\Models\Vehicle;
use App\Observers\AuditLogObserver;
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
        Customer::observe(AuditLogObserver::class);
        Vehicle::observe(AuditLogObserver::class);
        Leasing::observe(AuditLogObserver::class);
        Order::observe(AuditLogObserver::class);
        User::observe(AuditLogObserver::class);
    }
}
