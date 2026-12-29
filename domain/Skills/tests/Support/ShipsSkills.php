<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Support;

use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Models\Skill;
use Domain\Skills\Shipping\ShippedSkillWriter;

/**
 * Ships skills for a test, and changes them as a user does.
 */
trait ShipsSkills
{
    /**
     * Writes a skill the journal ships under the key, with the body.
     */
    private function ship(string $body, bool $isRequired = false, string $key = 'trial'): Skill
    {
        $skill = CreateSkillData::new(name: 'Trial', description: 'Read first.', body: $body, isRequired: $isRequired);

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new($key, $skill)));

        return Skill::query()->withRemoved()->shippedAs($key)->sole();
    }

    /**
     * Writes the skills this version ships and gives the journal's own.
     */
    private function journalSkill(): Skill
    {
        $this->app->make(ShippedSkillWriter::class)->write();

        return Skill::query()->shippedAs('journal')->sole();
    }

    /**
     * Gives the skill another body as the acting user.
     */
    private function rewrite(Skill $skill, string $body): void
    {
        $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: $body)));
    }
}
