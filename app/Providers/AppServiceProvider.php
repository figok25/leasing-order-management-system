<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Leasing;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Models\Vehicle;
use App\Observers\AuditLogObserver;
use Illuminate\Support\Facades\View;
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

        // Data dealer (nama, logo) tersedia otomatis di layout utama tanpa perlu
        // di-pass manual dari tiap controller.
        View::composer('layouts.app', function ($view) {
            $view->with('appSetting', Setting::current());
            $view->with('pendingOrdersCount', Order::where('status', 'pending')->count());
        });
    }
}
