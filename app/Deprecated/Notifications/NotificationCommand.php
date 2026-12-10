<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications;

use App\Deprecated\Bus\Command;

/**
 * The base every command of the Notifications domain extends.
 *
 * @template TResult
 *
 * @extends Command<TResult>
 *
 * @deprecated
 */
abstract readonly class NotificationCommand extends Command {}
