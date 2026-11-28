<?php

declare(strict_types=1);

namespace App\Problems\Contracts;

use App\Contracts\Events\Event;

/**
 * A committed change of a problem occurrence or of an owner's problem preferences: a listener typed on it receives
 * them all.
 */
interface ProblemEvent extends Event {}
