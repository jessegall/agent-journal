<?php

declare(strict_types=1);

namespace Domain\Reminders\Commands\Support;

use App\Deprecated\Bus\Contracts\CommandHandler;

/**
 * The base every command handler of Reminders extends.
 *
 * @deprecated
 */
abstract readonly class ReminderCommandHandler implements CommandHandler {}
