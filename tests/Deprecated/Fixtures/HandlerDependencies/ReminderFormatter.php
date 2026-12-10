<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Formats the reminder it is handed, which the rule allows; its query method is one the handler never calls, so it
 * does not count against the handler.
 */
final readonly class ReminderFormatter
{
    public function lineOf(ReminderResource $reminder): string
    {
        return "Reminder {$reminder->id}";
    }

    public function newestLine(): string
    {
        return (string) Reminder::query()->latest()->value('id');
    }
}
