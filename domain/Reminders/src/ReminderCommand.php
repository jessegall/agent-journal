<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Reminders domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class ReminderCommand extends Command implements CommandEntity, ReminderEntity {}
