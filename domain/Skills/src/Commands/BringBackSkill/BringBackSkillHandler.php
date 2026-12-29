<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\BringBackSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(BringBackSkillCommand::class)]
final readonly class BringBackSkillHandler extends CommandHandler
{
    /**
     * Puts the skill back.
     */
    public function handle(Skill $skill, Actor $actor): Skill
    {
        $skill->bringBack($actor);

        return $skill;
    }
}
