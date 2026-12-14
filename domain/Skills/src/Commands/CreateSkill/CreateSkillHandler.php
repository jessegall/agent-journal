<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\CreateSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Models\Skill;

#[Handles(CreateSkillCommand::class)]
final readonly class CreateSkillHandler extends CommandHandler
{
    /**
     * Creates the skill with the next number.
     */
    public function handle(Actor $actor, CreateSkillData $data): Skill
    {
        $sameFolder = Skill::query()->withFolderOf($data->name)->option();

        return Skill::create($actor, $sameFolder, $data);
    }
}
