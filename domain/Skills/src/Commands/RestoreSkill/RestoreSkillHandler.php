<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\RestoreSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Models\Skill;
use Domain\Skills\Models\SkillRevision;

#[Handles(RestoreSkillCommand::class)]
final readonly class RestoreSkillHandler extends CommandHandler
{
    /**
     * Restores the text of the version.
     */
    public function handle(Skill $skill, SkillRevision $revision, Actor $actor): Skill
    {
        $skill->restore($actor, $revision);

        return $skill;
    }
}
