<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\KeepSkillText;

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
 * Keeps the user's text of parts of a shipped skill over the new version.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand]
#[Policy(Skill::class, Authorize::Update)]
final readonly class KeepSkillTextCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(Skill::class)]
        public string $skillId,
        public ShippedPartsData $data,
    ) {}
}
