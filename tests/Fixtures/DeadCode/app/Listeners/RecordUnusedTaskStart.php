<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Events\UnusedTaskStarted;

final class RecordUnusedTaskStart
{
    public function handle(UnusedTaskStarted $event): void {}
}
