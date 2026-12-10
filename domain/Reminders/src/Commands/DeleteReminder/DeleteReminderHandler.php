<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\DeleteReminder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Reminders\Models\Reminder;

#[Handles(DeleteReminderCommand::class)]
final readonly class DeleteReminderHandler extends CommandHandler
{
    /**
     * Deletes the reminder.
     */
    public function handle(Reminder $reminder): void
    {
        $reminder->delete();
    }
}
