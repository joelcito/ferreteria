<?php

use App\Http\Middleware\PrevenirEnviosDuplicados;
use App\Http\Middleware\RolMiddleware;
use App\Jobs\EnviarNotificacionesJob;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [PrevenirEnviosDuplicados::class]);

        $middleware->alias([
            'rol' => RolMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        // $schedule->job(new \App\Jobs\EnviarNotificacionesJob)
        //         ->everyMinute()
        //         ->withoutOverlapping();

        $schedule->job(new \App\Jobs\EnviarNotificacionesJob)
                    ->sundays()
                    ->at('08:00');
    })
    ->create();
