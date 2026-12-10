<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * A skill was deleted.
 */
final readonly class SkillDeleted implements SkillEvent
{
    public function __construct(public string $skillId, public int $number) {}
}
