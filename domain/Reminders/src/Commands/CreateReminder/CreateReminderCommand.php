<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\CreateReminder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Support\Data\RecordIdentity;
use Domain\Reminders\Policies\ReminderPolicy;
use Domain\Reminders\ReminderCommand;

/**
 * Makes an open reminder for the caller, due at one moment written as a date and time; it answers the new reminder's
 * id.
 *
 * @extends ReminderCommand<RecordIdentity>
 */
#[Authorize(ReminderPolicy::class, AccessType::Create)]
final readonly class CreateReminderCommand extends ReminderCommand
{
    public function __construct(
        public string $title,
        public string $dueAt,
    ) {}
}
