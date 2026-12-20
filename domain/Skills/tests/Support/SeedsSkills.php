<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Support;

use Domain\Skills\Commands\CreateSkill\CreateSkillCommand;
use Domain\Skills\Commands\UpdateSkill\UpdateSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\UpdateSkillData;
use Domain\Skills\Resources\SkillResource;

/**
 * Seeds a skill of the signed-in actor, and later texts of it.
 */
trait SeedsSkills
{
    /**
     * What a seeded record says first.
     */
    private const string FIRST_BODY = 'Tag it.';

    /**
     * A new skill.
     */
    private function skill(string $name = 'Releases', string $body = self::FIRST_BODY): SkillResource
    {
        $data = CreateSkillData::new(name: $name, description: 'Before a release.', body: $body);

        return $this->dispatch(new CreateSkillCommand($data));
    }

    /**
     * Writes the text an hour later, so it is a version of its own.
     */
    private function writeLater(SkillResource $skill, string $body): SkillResource
    {
        $this->travel(1)->hours();

        return $this->dispatch(new UpdateSkillCommand($skill->id, UpdateSkillData::new(body: $body)));
    }
}
