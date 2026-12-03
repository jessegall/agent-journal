<?php

declare(strict_types=1);

namespace App\Skills\Events;

use App\Bus\Results\DefersUntilCommit;

/**
 * A generation of skills was retired.
 */
final readonly class SkillGenerationRetired implements SkillEvent
{
    use DefersUntilCommit;

    public function __construct(
        public string $generationId,
    ) {}
}
