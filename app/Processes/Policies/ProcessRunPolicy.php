<?php

declare(strict_types=1);

namespace App\Processes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\Contracts\Actor;
use App\Processes\Models\ProcessRun;

/**
 * Who may change a process run, such as stopping or retrying it, or replay a segment's output under a repaired reader:
 * the run's own actor, or an administrator of processes.
 */
final readonly class ProcessRunPolicy implements Policy
{
    public static function model(): string
    {
        return ProcessRun::class;
    }
}
