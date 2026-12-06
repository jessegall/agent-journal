<?php

declare(strict_types=1);

namespace App\Bus\Routines;

use App\Bus\Routines\Jobs\ResumeRoutine;
use App\Bus\Routines\Jobs\RunRoutineAttempt;
use Illuminate\Container\Attributes\Config;
use Illuminate\Contracts\Bus\Dispatcher;

final readonly class RoutineQueue
{
    public function __construct(
        private Dispatcher $bus,
        #[Config('routines.enabled')]
        private bool $isEnabled,
    ) {}

    public function resume(string $id): void
    {
        if ($this->isEnabled()) {
            $job = new ResumeRoutine($id);
            $this->bus->dispatch($job->afterCommit());
        }
    }

    public function attempt(string $runId, AttemptSelection $selection): void
    {
        if ($this->isEnabled()) {
            $job = new RunRoutineAttempt($runId, $selection->identity->entryId, $selection->generation);
            $this->bus->dispatch($job->afterCommit());
        }
    }

    public function isEnabled(): bool
    {
        return $this->isEnabled;
    }
}
