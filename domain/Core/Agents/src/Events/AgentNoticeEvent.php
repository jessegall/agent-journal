<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to work that waits for an agent running in a place of its own.
 */
interface AgentNoticeEvent extends BusMessage {}
