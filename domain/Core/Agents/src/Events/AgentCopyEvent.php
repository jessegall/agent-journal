<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something changed in the copy of the project an agent works in.
 */
interface AgentCopyEvent extends BusMessage {}
