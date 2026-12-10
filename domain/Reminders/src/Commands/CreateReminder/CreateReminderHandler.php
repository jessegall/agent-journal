<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\CreateReminder;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Reminders\Data\CreateReminderData;
use Domain\Reminders\Models\Reminder;

#[Handles(CreateReminderCommand::class)]
final readonly class CreateReminderHandler extends CommandHandler
{
    /**
     * Creates the reminder with the next number.
     */
    public function handle(Actor $actor, CreateReminderData $data): Reminder
    {
        return Reminder::create($actor, $data);
    }
}
