<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * Something happened to a notification or its receipt.
 *
 * @deprecated
 */
interface NotificationEvent extends Event {}
