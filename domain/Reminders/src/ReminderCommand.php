<?php

declare(strict_types=1);

namespace Domain\Reminders;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Reminders domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class ReminderCommand extends Command {}
