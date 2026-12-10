<?php

declare(strict_types=1);

namespace App\Notifications\Events;

use App\States\Contracts\Events\Event;

/**
 * Something happened to a notification or its receipt.
 *
 * @deprecated
 */
interface NotificationEvent extends Event {}
