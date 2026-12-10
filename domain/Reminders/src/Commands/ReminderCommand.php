<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a reminder.
 */
abstract readonly class ReminderCommand extends Command {}
