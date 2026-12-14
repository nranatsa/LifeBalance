<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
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
        // Template memakai Bootstrap, bukan Tailwind: tanpa ini ikon panah paginasi tampil sangat besar.
        Paginator::useBootstrapFive();
    }
}
