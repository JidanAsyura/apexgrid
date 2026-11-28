<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('admin-apexgrid', function (?User $user): bool {
            return $user !== null && (
                $user->email === 'admin@apexgrid.test' ||
                str_contains($user->email, 'admin')
            );
        });
    }
}
