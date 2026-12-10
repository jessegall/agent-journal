<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A skill was created.
 */
final readonly class SkillCreated implements SkillEvent
{
    public function __construct(public string $skillId, public int $number) {}
}
