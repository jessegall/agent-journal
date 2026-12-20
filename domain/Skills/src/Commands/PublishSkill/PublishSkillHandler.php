<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\PublishSkill;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;

#[Handles(PublishSkillCommand::class)]
final readonly class PublishSkillHandler extends CommandHandler
{
    /**
     * Publishes the draft.
     */
    public function handle(Skill $skill): Skill
    {
        $skill->publish();

        return $skill;
    }
}
