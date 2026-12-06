<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Bus\Command;
use App\Bus\CommandEntity;

/**
 * The base every command of the Notifications domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 */
abstract readonly class NotificationCommand extends Command implements CommandEntity, NotificationEntity {}
