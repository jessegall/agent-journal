<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RemoveShippedSkill;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

/**
 * Takes away the skill the journal no longer ships.
 */
#[Handles(RemoveShippedSkillCommand::class)]
final readonly class RemoveShippedSkillHandler extends CommandHandler
{
    /**
     * Removes the skill, which only a shipped one can be.
     */
    public function handle(RemoveShippedSkillCommand $command): void
    {
        $skill = Skill::query()->withRemoved()->shippedOutside([])->findOrFail($command->skillId);

        $skill->removeShipped();
    }
}
