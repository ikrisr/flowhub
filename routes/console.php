<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| FlowHub - Automatizaciones programadas
|--------------------------------------------------------------------------
|
| Cada minuto Laravel ejecuta este comando.
| El comando revisa cuáles automatizaciones de tipo "schedule"
| deben dispararse en ese momento.
|
*/
Schedule::command('automations:run-scheduled')
    ->everyMinute()
    ->withoutOverlapping();
