<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkills;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Skills\Commands\SkillCommand;
use Domain\Skills\Data\SkillReadingData;
use Domain\Skills\Models\Skill;

/**
 * Opens several skills at once for the actor and gives each as the actor has it in use.
 *
 * @extends SkillCommand<list<SkillReadingData>>
 */
#[Atomic]
final readonly class ReadSkillsCommand extends SkillCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    /**
     * @param  list<string>  $skillIds
     */
    public function __construct(
        #[Target(Skill::class)]
        public array $skillIds,
    ) {}
}
