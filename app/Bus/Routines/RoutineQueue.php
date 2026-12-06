<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\Jobs\RunRoutineAttempt;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Config\Repository;

final readonly class RoutineQueue
{
    public function __construct(private Dispatcher $bus, private Repository $config) {}

    public function resume(string $id): void
    {
        if ($this->enabled()) {
            $job = new ResumeRoutine($id);
            $this->bus->dispatch($job->afterCommit());
        }
    }

    public function attempt(string $runId, AttemptSelection $selection): void
    {
        if ($this->enabled()) {
            $job = new RunRoutineAttempt($runId, $selection->identity->entryId, $selection->generation);
            $this->bus->dispatch($job->afterCommit());
        }
    }

    public function enabled(): bool
    {
        return $this->config->boolean('routines.enabled');
    }
}
