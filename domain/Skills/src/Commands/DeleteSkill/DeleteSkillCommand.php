<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DeleteSkill;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;

/**
 * Deletes a skill.
 */
final readonly class DeleteSkillCommand extends SkillCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
