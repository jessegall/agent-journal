<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\UpdateReminder;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Data\UpdateReminderData;
use Domain\Reminders\Models\Reminder;

/**
 * Changes a reminder.
 */
final readonly class UpdateReminderCommand extends ReminderCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Reminder::class)]
        public string $reminderId,
        public UpdateReminderData $data,
    ) {}
}
