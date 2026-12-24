<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\UpdateSkill;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Changes a skill.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class UpdateSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  string  $skillId
     * @param  UpdateSkillData  $data
     * @param  bool  $isNewRevision  whether the text is a version of its own, also while the actor goes on writing
     */
    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
        public UpdateSkillData $data,
        public bool $isNewRevision = false,
    ) {}
}
