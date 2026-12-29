<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\TakeBackSkillReset;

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
 * Gives the parts the last reset of a skill replaced their text again.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand]
#[Policy(Skill::class, Authorize::Update)]
final readonly class TakeBackSkillResetCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
    ) {}
}
