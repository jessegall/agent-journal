<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use Illuminate\Container\Attributes\Scoped;

/**
 * Counts the jobs that run now, those that run inside a request among them.
 */
#[Scoped]
final class RunningJobs
{
    private int $count = 0;

    /**
     * Notes that a job starts.
     */
    public function begin(): void
    {
        $this->count++;
    }

    /**
     * Notes that a job ended.
     */
    public function end(): void
    {
        $this->count = max(0, $this->count - 1);
    }

    /**
     * Whether a job runs now.
     */
    public function isRunning(): bool
    {
        return $this->count > 0;
    }
}
