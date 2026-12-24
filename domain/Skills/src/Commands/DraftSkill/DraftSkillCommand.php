<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DraftSkill;

use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Bus\Enums\PageAccess;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Resources\SkillResource;

/**
 * Gives the actor an empty skill to write in, which nobody else sees until it is published.
 *
 * @extends SkillCommand<SkillResource>
 */
#[PageCommand(PageAccess::Everyone)]
final readonly class DraftSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;
}
