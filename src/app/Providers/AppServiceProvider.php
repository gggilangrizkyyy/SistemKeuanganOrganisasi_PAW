<?php

namespace App\Providers;

use App\Models\Transaction;
use App\Observers\TransactionObserver;
use App\View\Composers\NavigationComposer;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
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
        Transaction::observe(TransactionObserver::class);

        Paginator::useBootstrapFive();

        View::composer('layouts.app', NavigationComposer::class);

        Blade::directive(
            'rupiah',
            fn (string $expression): string => "<?php echo e(\\App\\Support\\Formatters::rupiah({$expression})); ?>",
        );

        Blade::directive(
            'tanggal',
            fn (string $expression): string => "<?php echo e(\\App\\Support\\Formatters::date({$expression})); ?>",
        );

        Blade::directive(
            'tanggal_waktu',
            fn (string $expression): string => "<?php echo e(\\App\\Support\\Formatters::dateTime({$expression})); ?>",
        );
    }
}
