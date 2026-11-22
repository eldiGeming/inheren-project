<?php

namespace App\Providers;

use App\Http\Middleware\SetAuditInternalContext;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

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
        if (app()->environment('production')) {
            app()->useStoragePath('/tmp');
        }

        // Livewire updates of /audit-internal pages go to Livewire's own endpoint; re-run the audit
        // context there too (audit guard, Indonesian locale, Jakarta time).
        Livewire::addPersistentMiddleware([SetAuditInternalContext::class]);
    }
}
