<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\UpdateReminder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Models\Reminder;

#[Handles(UpdateReminderCommand::class)]
final readonly class UpdateReminderHandler extends CommandHandler
{
    /**
     * Updates the reminder with the given changes.
     */
    public function handle(Reminder $reminder, UpdateReminderData $data): Reminder
    {
        $reminder->updateWith($data);

        return $reminder;
    }
}
