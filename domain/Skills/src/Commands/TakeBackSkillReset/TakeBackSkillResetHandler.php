<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\TakeBackSkillReset;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(TakeBackSkillResetCommand::class)]
final readonly class TakeBackSkillResetHandler extends CommandHandler
{
    /**
     * Takes the last reset back.
     */
    public function handle(Skill $skill, Actor $actor): Skill
    {
        $skill->takeBackReset($actor);

        return $skill;
    }
}
