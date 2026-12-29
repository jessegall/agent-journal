<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\BringBackSkill;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Puts back a shipped skill a user deleted.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand]
#[Policy(Skill::class, Authorize::Update)]
final readonly class BringBackSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
