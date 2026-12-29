<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\KeepSkillText;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Domains\Data\ShippedPartsData;
use Domain\Skills\Models\Skill;

#[Handles(KeepSkillTextCommand::class)]
final readonly class KeepSkillTextHandler extends CommandHandler
{
    /**
     * Keeps the user's text of the parts.
     */
    public function handle(Skill $skill, Actor $actor, ShippedPartsData $data): Skill
    {
        $skill->keepOwnText($actor, $data);

        return $skill;
    }
}
