<?php

declare(strict_types=1);

use App\Engine\Domains\RunningWorkReader;
use App\Engine\Updates\UpdateHold;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('journal:running-work', function (RunningWorkReader $reader): void {
    foreach ($reader->lines() as $line) {
        $this->line($line);
    }
})->purpose('Print the work going on now that an update waits for, one line each');

Artisan::command('journal:hand-over', function (UpdateHold $hold): void {
    $hold->handOver();
})->purpose('Send the requests this app holds for an update on to the app that replaces it');
