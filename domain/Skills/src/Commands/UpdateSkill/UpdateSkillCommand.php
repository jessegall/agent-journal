<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\UpdateSkill;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;

/**
 * Changes a skill.
 */
final readonly class UpdateSkillCommand extends SkillCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(Skill::class)]
        public string $skillId,
        public UpdateSkillData $data,
    ) {}
}
