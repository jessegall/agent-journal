<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Works out from the reminder it is handed whether it is due, which the rule allows: same input, same answer.
 */
final readonly class ReminderValidator
{
    public function isDue(ReminderResource $reminder): bool
    {
        return ! $reminder->isFired;
    }
}
