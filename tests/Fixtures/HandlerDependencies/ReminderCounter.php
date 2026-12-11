<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Keeps a count between calls, which the rule refuses: the same input gives a different answer the next time.
 */
final class ReminderCounter
{
    private int $fired = 0;

    public function countFired(): int
    {
        return ++$this->fired;
    }
}
