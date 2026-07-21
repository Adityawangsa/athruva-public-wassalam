<?php

namespace App\Providers;

use App\Adapters\Midtrans\MidtransAdapter;
use App\Interfaces\PaymentGatewayInterface;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind PaymentGatewayInterface ke MidtransAdapter.
        // Jika di masa depan ingin beralih ke Xendit/Stripe, cukup ganti binding ini.
        $this->app->bind(PaymentGatewayInterface::class, MidtransAdapter::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
