<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DeleteSkill;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;

/**
 * Deletes a skill.
 *
 * @extends SkillCommand<null>
 */
#[Atomic]
#[PageCommand(PageAccess::Everyone, PageOutcome::List)]
final readonly class DeleteSkillCommand extends SkillCommand
{
    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
