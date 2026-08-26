<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Vite;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Descomente o bloco abaixo APENAS SE o seu cPanel obrigar o uso da pasta 'public_html'
        // e você tiver renomeado a pasta 'public' original do Laravel para 'public_html'.
        
        /*
        $this->app->bind('path.public', function() {
            return base_path('public_html');
        });
        */
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        
        Vite::prefetch(concurrency: 3);
    }
}
