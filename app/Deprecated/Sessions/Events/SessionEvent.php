<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about agents' sessions, runtimes, starts and starts: every event of that subject implements it, so a listener
 * typed on it receives them all.
 *
 * @deprecated
 */
interface SessionEvent extends Event {}
