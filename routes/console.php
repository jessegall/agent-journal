<?php

declare(strict_types=1);

use App\Engine\Domains\RunningWorkReader;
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
