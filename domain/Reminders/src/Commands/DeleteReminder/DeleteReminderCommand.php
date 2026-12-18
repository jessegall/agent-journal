<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\DeleteReminder;

use App\Engine\Bus\Attributes\Target;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Models\Reminder;

/**
 * Deletes a reminder.
 *
 * @extends ReminderCommand<null>
 */
final readonly class DeleteReminderCommand extends ReminderCommand
{
    public function __construct(
        #[Target(Reminder::class)]
        public string $reminderId,
    ) {}
}
