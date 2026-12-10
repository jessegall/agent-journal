<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\FinishReminder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use Domain\Reminders\Policies\ReminderPolicy;
use Domain\Reminders\ReminderCommand;

/**
 * Marks one of the caller's open reminders done.
 *
 * @extends ReminderCommand<null>
 */
#[Authorize(ReminderPolicy::class, AccessType::Update)]
final readonly class FinishReminderCommand extends ReminderCommand
{
    public function __construct(public string $reminderId) {}
}
