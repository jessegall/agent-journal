<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\FinishReminder;

use Domain\Reminders\ReminderCommand;

/**
 * Marks one of the caller's open reminders done.
 *
 * @extends ReminderCommand<null>
 *
 * @deprecated
 */
final readonly class FinishReminderCommand extends ReminderCommand
{
    public function __construct(public string $reminderId) {}
}
