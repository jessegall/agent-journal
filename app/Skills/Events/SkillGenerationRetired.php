<?php

declare(strict_types=1);

namespace App\Skills\Events;

/**
 * A generation of skills was retired.
 *
 * @deprecated
 */
final readonly class SkillGenerationRetired implements SkillEvent
{
    public function __construct(
        public string $generationId,
    ) {}
}
