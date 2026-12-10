<?php

declare(strict_types=1);

namespace App\Sessions\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about agents' sessions, runtimes, starts and starts: every event of that subject implements it, so a listener
 * typed on it receives them all.
 *
 * @deprecated
 */
interface SessionEvent extends Event {}
