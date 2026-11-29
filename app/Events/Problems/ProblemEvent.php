<?php

declare(strict_types=1);

namespace App\Events\Problems;

use App\Contracts\Events\Event;

/**
 * A fact about problems: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface ProblemEvent extends Event {}
