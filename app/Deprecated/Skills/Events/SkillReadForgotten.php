<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Skills\Contracts\SkillSessionEvent;
use App\Deprecated\Skills\Events\SkillEvent;

/**
 * A read of a skill was forgotten, because its agent's session started afresh.
 *
 * @deprecated
 */
final readonly class SkillReadForgotten implements SkillEvent, SkillSessionEvent
{
    public function __construct(
        public string $sessionId,
        public string $skillKey,
    ) {}
}
