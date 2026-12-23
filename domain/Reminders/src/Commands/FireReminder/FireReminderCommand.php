<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\FireReminder;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Models\Reminder;
use Domain\Reminders\Resources\ReminderResource;

/**
 * Notifies whoever set the reminder that it is due, once.
 *
 * @extends ReminderCommand<ReminderResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class FireReminderCommand extends ReminderCommand
{
    public function __construct(
        #[Target(Reminder::class)]
        public string $reminderId,
    ) {}
}
