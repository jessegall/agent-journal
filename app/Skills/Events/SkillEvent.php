<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Skills\SkillEntity;
use App\States\Contracts\Events\Event;

/**
 * A fact about skills: every event of that subject implements it, so a listener typed on it receives them all.
 */
interface SkillEvent extends Event, SkillEntity {}
