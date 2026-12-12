<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\CreateSkill;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\CreateSkillData;

/**
 * Creates a skill with the next skill number.
 */
final readonly class CreateSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        public CreateSkillData $data,
    ) {}
}
