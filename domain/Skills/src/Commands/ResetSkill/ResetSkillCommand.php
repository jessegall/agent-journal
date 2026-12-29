<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ResetSkill;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Models\Skill;
use Domain\Skills\Resources\SkillResource;

/**
 * Gives parts of a shipped skill what the journal ships.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand]
#[Policy(Skill::class, Authorize::Update)]
final readonly class ResetSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
        public ShippedPartsData $data,
    ) {}
}
