<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->describe('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled tasks
|--------------------------------------------------------------------------
|
| They run when the server calls "php artisan schedule:run" every minute.
|
*/

// Downloaded .po files are reused for 10 minutes and the generated ones are sent at once,
// so anything older than an hour is a leftover.
Schedule::command('wp-translation:clean-po-files --minutes=60')
    ->hourly()
    ->withoutOverlapping();
