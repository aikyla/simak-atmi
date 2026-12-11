<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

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
        Gate::define('access-input-pages', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('manage-users', fn (User $user) => $user->hasRole('Admin'));
        Gate::define('manage-coa', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('edit-coa', fn (User $user) => $user->hasRole('Admin'));
        Gate::define('delete-coa', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('create-anggaran', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('manage-anggaran', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('delete-anggaran', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('manage-transaksi', fn (User $user) => $user->hasRole('Admin', 'Staf'));
        Gate::define('manage-bank-transactions', fn (User $user) => $user->hasRole('Admin'));
        Gate::define('manage-period-lock', fn (User $user) => $user->hasRole('Admin'));
        
        if (
            config('app.env') === 'production' ||
            str_contains(request()->getHost(), 'ngrok') ||
            str_contains(request()->getHost(), 'railway.app')
        ) {
            URL::forceScheme('https');
        }
    }
}
