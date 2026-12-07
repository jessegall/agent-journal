<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\FinishReminder;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use Domain\Reminders\Policies\ReminderPolicy;
use Domain\Reminders\ReminderCommand;

/**
 * Marks one of the caller's open reminders done.
 *
 * @extends ReminderCommand<null>
 */
#[HandledBy(FinishReminderHandler::class)]
#[Authorize(ReminderPolicy::class, AccessType::Edit)]
final readonly class FinishReminderCommand extends ReminderCommand
{
    public function __construct(public string $reminderId) {}
}
