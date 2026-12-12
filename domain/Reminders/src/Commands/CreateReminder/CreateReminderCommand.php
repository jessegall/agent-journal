<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\CreateReminder;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Data\CreateReminderData;

/**
 * Creates a reminder with the next reminder number.
 */
final readonly class CreateReminderCommand extends ReminderCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateReminderData $data,
    ) {}
}
