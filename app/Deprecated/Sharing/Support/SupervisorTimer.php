<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use Closure;

/**
 * One of the sharing supervisor's timers: work it runs every so many seconds, first at once.
 *
 * @deprecated
 */
final class SupervisorTimer
{
    private int $dueAt = 0;

    /**
     * @param  Closure(): void  $work
     */
    public function __construct(
        private readonly int $intervalSeconds,
        private readonly Closure $work,
    ) {}

    /**
     * Runs the work when its time came, and sets when it runs next.
     */
    public function runIfDue(int $now): void
    {
        if ($this->isBeforeDeadline($now)) {
            return;
        }

        ($this->work)();
        $this->dueAt = $now + $this->intervalSeconds;
    }

    private function isBeforeDeadline(int $now): bool
    {
        return $now < $this->dueAt;
    }
}
