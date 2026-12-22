<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RemoveShippedSkill;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;

/**
 * Takes away a skill an earlier version of the journal shipped and this one no longer does.
 *
 * @extends SkillCommand<void>
 */
#[InternalCommand]
final readonly class RemoveShippedSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $skillId,
    ) {}
}
