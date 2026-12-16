<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * An actor read a skill.
 */
final readonly class SkillRead implements SkillEvent
{
    public function __construct(public string $skillId, public string $readerId, public string $name) {}
}
