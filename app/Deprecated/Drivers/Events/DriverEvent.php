<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * Something happened in a driver: a hook call it recorded or a tool call that finished.
 *
 * @deprecated
 */
interface DriverEvent extends Event {}
