<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Reads the newest due time from the records, reached through its interface, which the rule refuses.
 */
final readonly class DatabaseReminderStore implements ReminderStore
{
    public function newestDueAt(): string
    {
        return (string) Reminder::query()->latest()->value('due_at');
    }
}
