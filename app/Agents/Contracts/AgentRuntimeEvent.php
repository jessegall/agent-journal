<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\States\Contracts\Events\Event;

/**
 * A change to a agent runtime: every event of it implements this, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface AgentRuntimeEvent extends Event {}
