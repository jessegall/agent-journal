<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * A fact about skills: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface SkillEvent extends Event {}
