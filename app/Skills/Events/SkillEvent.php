<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\States\Contracts\Events\Event;

/**
 * A fact about skills: every event of that subject implements it, so a listener typed on it receives them all.
 *
 * @deprecated
 */
interface SkillEvent extends Event {}
