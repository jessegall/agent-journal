<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkill;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Opens a skill: records the actor as its reader and gives the skill back.
 *
 * @extends SkillCommand<SkillResource>
 */
final readonly class ReadSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
