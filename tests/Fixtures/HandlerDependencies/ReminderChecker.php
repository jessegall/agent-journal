<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Works out from the reminder it is handed whether it is due, which the rule allows: same input, same answer.
 */
final readonly class ReminderChecker
{
    public function isDue(Reminder $reminder): bool
    {
        return $reminder->isDue();
    }
}
