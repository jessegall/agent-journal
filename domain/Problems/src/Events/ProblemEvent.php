<?php

declare(strict_types=1);

namespace Domain\Problems\Events;

use App\States\Contracts\Events\Event;
use Domain\Problems\ProblemEntity;

/**
 * A fact about problems: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface ProblemEvent extends Event, ProblemEntity {}
