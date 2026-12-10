<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Skills\Contracts\SkillSessionEvent;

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
