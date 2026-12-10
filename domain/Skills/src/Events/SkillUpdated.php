<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A skill changed.
 */
final readonly class SkillUpdated implements SkillEvent
{
    public function __construct(public string $skillId, public int $number) {}
}
