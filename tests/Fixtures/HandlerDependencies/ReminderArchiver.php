<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Changes the reminder it is handed, which the rule refuses: only the handler changes records.
 */
final readonly class ReminderArchiver
{
    public function archive(Reminder $reminder): void
    {
        $reminder->archive();
    }
}
