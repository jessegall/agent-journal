<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerHelpers;

/**
 * Reads records only through another helper, which the rule refuses as well: the walk finds it.
 */
final readonly class ReminderSummary
{
    public function __construct(private ReminderLookup $lookup) {}

    public function lineOf(Reminder $reminder): string
    {
        return "{$reminder->getKey()} {$this->lookup->newestDueAt()}";
    }
}
