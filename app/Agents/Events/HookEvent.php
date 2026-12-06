<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\AgentEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about hook calls and what the work states answer to them: every event of that subject implements it, so a
 * listener typed on it receives them all.
 */
interface HookEvent extends AgentEntity, Event {}
