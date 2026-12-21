<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\WriteShippedSkill;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\ShippedSkillData;

/**
 * Writes a skill the journal ships as it is in this version; one that a user changed stays as it is.
 *
 * @extends SkillCommand<void>
 */
#[InternalCommand]
final readonly class WriteShippedSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public ShippedSkillData $data,
    ) {}
}
