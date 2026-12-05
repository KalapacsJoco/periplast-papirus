<?php

namespace App\Providers;

use App\Auth\TabAuthentication;
use App\Models\Color;
use App\Models\Machine;
use App\Models\Mould;
use App\Models\Order;
use App\Models\Product;
use App\Models\SpecialPermissionRequest;
use App\Observers\ColorUsageObserver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        Auth::viaRequest('papirus-tab', fn (Request $request) => app(TabAuthentication::class)->userForRequest($request));

        foreach ([Color::class, Machine::class, Mould::class, Order::class, Product::class, SpecialPermissionRequest::class] as $model) {
            $model::observe(ColorUsageObserver::class);
        }
    }
}
