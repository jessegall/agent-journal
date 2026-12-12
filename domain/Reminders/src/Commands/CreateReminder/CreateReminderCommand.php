<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\CreateReminder;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Reminders\Commands\ReminderCommand;
use Domain\Reminders\Data\CreateReminderData;

/**
 * Creates a reminder with the next reminder number.
 */
final readonly class CreateReminderCommand extends ReminderCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateReminderData $data,
    ) {}
}
