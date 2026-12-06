<?php

declare(strict_types=1);

namespace App\States\Events;

use App\States\Contracts\Events\Event;
use App\States\StateEntity;

/**
 * A fact about the engine and its ticks: every event of that subject implements it, so a listener typed on it receives them
 * all.
 */
interface EngineEvent extends Event, StateEntity {}
