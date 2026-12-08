<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Hands a handler a value it read from the records itself, which the rule refuses.
 */
final readonly class ReminderLookup
{
    public function newestDueAt(): string
    {
        return (string) Reminder::query()->latest()->value('due_at');
    }
}
