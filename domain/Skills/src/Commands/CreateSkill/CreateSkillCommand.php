<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\CreateSkill;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Resources\SkillResource;

/**
 * Creates a skill with the next skill number.
 *
 * @extends SkillCommand<SkillResource>
 */
final readonly class CreateSkillCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateSkillData $data,
    ) {}
}
