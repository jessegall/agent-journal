<?php

declare(strict_types=1);

namespace App\Bus\Routines\Jobs;

use App\Bus\Routines\RoutineQueue;
use App\Bus\Routines\RoutineRunner;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

final class ResumeRoutine implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly string $runId) {}

    public function handle(RoutineQueue $queue, RoutineRunner $runner): void
    {
        if ($queue->isEnabled()) {
            $runner->resume($this->runId);
        }
    }
}
