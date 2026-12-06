<?php

declare(strict_types=1);

namespace App\Bus\Routines\Jobs;

use App\Bus\Routines\AsyncActionDispatcher;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class RunRoutineAttempt implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly string $runId,
        public readonly string $entryId,
        public readonly int $generation,
    ) {}

    public function handle(Repository $config, AsyncActionDispatcher $actions): void
    {
        if ($config->boolean('routines.enabled')) {
            $actions->work($this->runId, $this->entryId, $this->generation);
        }
    }
}
