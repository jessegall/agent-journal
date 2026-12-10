<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\CreateSkill;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\CreateSkillData;

/**
 * Creates a skill with the next skill number.
 */
final readonly class CreateSkillCommand extends SkillCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        public CreateSkillData $data,
    ) {}
}
