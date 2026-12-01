<?php

declare(strict_types=1);

namespace App\Profiles\Enums;

/**
 * How many subagents of a profile may exist at once: one designated subagent for the whole installation, a fresh one for
 * each new job, or reuse of the best fitting idle one.
 */
enum InstancePolicy: string
{
    case Single = 'single';
    case PerJob = 'per_job';
    case Reusable = 'reusable';

    /**
     * How a profile's page names it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Single => 'One at a time',
            self::PerJob => 'A new one per job',
            self::Reusable => 'Reusable',
        };
    }
}
