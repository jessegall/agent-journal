<?php

declare(strict_types=1);

namespace Domain\Notifications\Commands;

use App\Engine\Bus\Command;

/**
 * The base of every command on a notification.
 */
abstract readonly class NotificationCommand extends Command {}
