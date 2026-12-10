<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\DeleteReminder;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Models\Reminder;

/**
 * Deletes a reminder.
 */
final readonly class DeleteReminderCommand extends ReminderCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Reminder::class)]
        public string $reminderId,
    ) {}
}
