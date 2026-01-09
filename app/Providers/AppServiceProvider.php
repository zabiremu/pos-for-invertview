<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register tenant context as singleton so it persists throughout request
        $this->app->singleton('tenant.context', function ($app) {
            return new \App\Services\TenantContext();
        });
        
        // Also bind the class itself as singleton
        $this->app->singleton(\App\Services\TenantContext::class, function ($app) {
            return $app->make('tenant.context');
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
