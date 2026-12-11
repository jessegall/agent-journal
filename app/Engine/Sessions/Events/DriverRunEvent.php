<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of an agent's driver run, such as a hook call or the run's end.
 */
interface DriverRunEvent extends BusMessage {}
