<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DraftSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(DraftSkillCommand::class)]
final readonly class DraftSkillHandler extends CommandHandler
{
    /**
     * Gives the actor's empty draft, the one they left when there is one.
     */
    public function handle(Actor $actor): Skill
    {
        return Skill::draft($actor);
    }
}
