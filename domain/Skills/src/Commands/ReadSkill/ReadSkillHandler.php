<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\ReadSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(ReadSkillCommand::class)]
final readonly class ReadSkillHandler extends CommandHandler
{
    /**
     * Opens the skill for the actor.
     */
    public function handle(Skill $skill, Actor $actor): Skill
    {
        $skill->read($actor);

        return $skill;
    }
}
