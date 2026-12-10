<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about problems: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface ProblemEvent extends Event {}
