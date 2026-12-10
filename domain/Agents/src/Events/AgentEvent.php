<?php

declare(strict_types=1);

namespace Domain\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to an agent.
 */
interface AgentEvent extends BusMessage {}
