<?php

namespace App\Providers;

use App\Http\Responses\RoleBasedLoginResponse;
use App\Models\Rapor;
use App\Policies\RaporPolicy;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponse::class, RoleBasedLoginResponse::class);
    }

    public function boot(): void
    {
        Gate::policy(Rapor::class, RaporPolicy::class);

        if (app()->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
