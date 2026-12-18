<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of the session an agent has on a driver.
 */
interface AgentSessionEvent extends BusMessage {}
