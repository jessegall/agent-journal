<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\PublishSkill;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Publishes a draft, so everybody finds the skill and agents can get it.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class PublishSkillCommand extends SkillCommand
{
    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
