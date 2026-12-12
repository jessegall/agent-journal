<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the container an agent's turns run in.
 */
interface AgentContainerEvent extends BusMessage {}
