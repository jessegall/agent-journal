<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\FireReminder;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Reminders\Jobs\TellOfReminder;
use Domain\Reminders\Models\Reminder;
use Generator;

#[Handles(FireReminderCommand::class)]
final readonly class FireReminderHandler extends CommandHandler
{
    /**
     * Ends the reminder, and has its actor notified of it; nothing for one that ended meanwhile.
     *
     * @param  FireReminderCommand  $command
     * @param  Reminder  $reminder
     * @return Generator<int, TellOfReminder, mixed, Reminder>
     */
    public function handle(FireReminderCommand $command, Reminder $reminder): Generator
    {
        if ($reminder->fire()) {
            yield new TellOfReminder($command->reminderId);
        }

        return $reminder;
    }
}
