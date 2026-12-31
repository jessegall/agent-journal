<?php

declare(strict_types=1);

use App\Engine\Domains\ReleaseValidatorReader;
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

Artisan::command('journal:check-release {--agent-images}', function (ReleaseValidatorReader $validators): int {
    $problems = $validators->problems();

    foreach ($problems as $problem) {
        $this->line($problem);
    }

    if ($problems !== []) {
        return 1;
    }

    if ($this->option('agent-images')) {
        return $this->call('agent-images:ready');
    }

    return 0;
})->purpose('Print each fault the release ships and fail on one; with the option also make its agent images');

Artisan::command('journal:hand-over', function (UpdateHold $hold): void {
    $hold->handOver();
})->purpose('Send the requests this app holds for an update on to the app that replaces it');
