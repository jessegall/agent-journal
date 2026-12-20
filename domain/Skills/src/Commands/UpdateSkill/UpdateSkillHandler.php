<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\UpdateSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;

#[Handles(UpdateSkillCommand::class)]
final readonly class UpdateSkillHandler extends CommandHandler
{
    /**
     * Updates the skill with the given changes.
     */
    public function handle(UpdateSkillCommand $command, Skill $skill, Actor $actor, UpdateSkillData $data): Skill
    {
        $skill->updateWith($actor, $data, $command->isNewRevision);

        return $skill;
    }
}
