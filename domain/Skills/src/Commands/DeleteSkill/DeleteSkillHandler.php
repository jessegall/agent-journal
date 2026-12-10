<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\DeleteSkill;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(DeleteSkillCommand::class)]
final readonly class DeleteSkillHandler extends CommandHandler
{
    /**
     * Deletes the skill.
     */
    public function handle(Skill $skill): void
    {
        $skill->delete();
    }
}
