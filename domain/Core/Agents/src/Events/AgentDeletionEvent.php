<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent is gone.
 */
interface AgentDeletionEvent extends BusMessage {}
