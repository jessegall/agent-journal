<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\UpdateSkill;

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
    public function handle(Skill $skill, UpdateSkillData $data): Skill
    {
        $sameFolder = Skill::query()->withFolderOf($data->nameOr($skill->name))->option();

        $skill->updateWith($sameFolder, $data);

        return $skill;
    }
}
