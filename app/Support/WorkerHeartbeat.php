<?php

declare(strict_types=1);

namespace App\Support;

final class WorkerHeartbeat
{
    public static function record(): void
    {
        $path = getenv('JOURNAL_WORKER_HEARTBEAT');

        if ($path !== false && $path !== '') {
            touch($path);
        }
    }
}
