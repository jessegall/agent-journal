<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RestoreSkill;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Child;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageOutcome;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Models\SkillRevision;
use Domain\Skills\Resources\SkillResource;

/**
 * Gives a skill the text of one of its earlier versions again.
 *
 * @extends SkillCommand<SkillResource>
 */
#[Policy(Skill::class, Authorize::Update)]
#[PageCommand(outcome: PageOutcome::Record)]
final readonly class RestoreSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
        #[Child(SkillRevision::class)]
        public string $revisionId,
    ) {}
}
