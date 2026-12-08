<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Works out a value for a handler, which the rule allows: the handler decides what to do with it.
 */
final readonly class SnoozeCalculator
{
    public function nextDueAt(Reminder $reminder): string
    {
        return (string) $reminder->getAttribute('due_at');
    }
}
