<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Events;

use App\Deprecated\Skills\Events\SkillEvent;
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
