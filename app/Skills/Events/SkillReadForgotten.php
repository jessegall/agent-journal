<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Skills\Contracts\SkillSessionEvent;

/**
 * A read of a skill was forgotten, because its agent's session started afresh.
 */
final readonly class SkillReadForgotten implements SkillEvent, SkillSessionEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $sessionId,
        public string $skillKey,
    ) {}
}
