<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        // Each translation request downloads files from translate.wordpress.org, which
        // rate limits this server's IP, so limit how often a client can send the form.
        RateLimiter::for('translations', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())->response(function () {
                return redirect()->back()
                    ->withInput()
                    ->withErrors(['global-errors' => 'Too many requests. Please, wait a minute before generating another .po file.']);
            });
        });
    }
}
