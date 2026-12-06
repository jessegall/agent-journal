<?php

declare(strict_types=1);

namespace App\Drivers\Events;

use App\Drivers\DriverEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened in a driver: a hook call it recorded or a tool call that finished.
 */
interface DriverEvent extends DriverEntity, Event {}
