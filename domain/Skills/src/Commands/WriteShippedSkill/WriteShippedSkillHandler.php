<?php

declare(strict_types=1);

namespace Domain\Skills\Commands\WriteShippedSkill;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;

#[Handles(WriteShippedSkillCommand::class)]
final readonly class WriteShippedSkillHandler extends CommandHandler
{
    /**
     * Creates the skill, or gives it the new text the journal has for it.
     */
    public function handle(Actor $actor, ShippedSkillData $data): void
    {
        $written = Skill::query()->shippedAs($data->key)->lockForUpdate()->option();

        foreach ($written as $skill) {
            $skill->updateShipped($actor, $data);

            return;
        }

        Skill::createShipped($actor, $data);
    }
}
