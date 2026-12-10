<?php

declare(strict_types=1);

namespace App\States\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about the engine and its ticks: every event of that subject implements it, so a listener typed on it receives them
 * all.
 *
 * @deprecated
 */
interface EngineEvent extends Event {}
