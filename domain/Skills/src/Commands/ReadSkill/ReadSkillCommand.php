<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkill;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;

/**
 * Opens a skill: records the actor as its reader and gives the skill back.
 */
final readonly class ReadSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
