<?php

namespace App\Providers;

use App\Session\FileSessionHandler;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // «file» session драйверыг өөрсдийн handler-ээр солино.
        // Шалтгаан: Laravel 9-ийн FileSessionHandler нь PHP 9.0-д заавал болох
        // create_sid()/validateId() аргуудгүй тул PHP 8.6 дээр warning өгдөг.
        Session::extend('file', function ($app) {
            return new FileSessionHandler(
                $app['files'],
                $app['config']->get('session.files'),
                $app['config']->get('session.lifetime')
            );
        });
    }
}
