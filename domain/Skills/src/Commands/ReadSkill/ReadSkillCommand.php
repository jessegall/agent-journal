<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkill;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;

/**
 * Opens a skill for the actor and gives it as the actor has it in use.
 *
 * @extends SkillCommand<SkillReadingData>
 */
#[Atomic]
final readonly class ReadSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
