<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Reads records only through another class, which the rule refuses as well: the walk finds it.
 */
final readonly class ReminderSummary
{
    public function __construct(private ReminderLookup $lookup) {}

    public function lineOf(Reminder $reminder): string
    {
        return "{$reminder->getKey()} {$this->lookup->newestDueAt()}";
    }
}
