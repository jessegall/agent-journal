<?php

declare(strict_types=1);

namespace Domain\Skills\Events;

/**
 * An actor started a skill that nobody else sees yet.
 */
final readonly class SkillDrafted implements SkillEvent
{
    public function __construct(public string $skillId, public int $number) {}
}
