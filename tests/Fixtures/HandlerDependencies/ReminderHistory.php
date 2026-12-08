<?php

declare(strict_types=1);

namespace Tests\Fixtures\HandlerDependencies;

/**
 * Queries a relation of the reminder it is handed, which the rule refuses: a relation query reads records.
 */
final readonly class ReminderHistory
{
    public function lastSnoozeOf(Reminder $reminder): Reminder|null
    {
        return $reminder->snoozes()->latest()->first();
    }
}
