<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Support;

use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Models\Skill;

/**
 * Ships skills that words of a message ask for.
 */
trait ShipsWordSkills
{
    /**
     * Writes a skill the journal ships that a message with one of the words asks for.
     *
     * @param  string  $key
     * @param  string  $name
     * @param  list<string>  $words
     * @return Skill
     */
    private function shipWords(string $key, string $name, array $words): Skill
    {
        $data = CreateSkillData::new(name: $name, description: 'Read first.', body: '# Text');

        $triggers = [[
            'key' => 'message.word',
            'words' => $words,
        ]];

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new($key, $data, $triggers)));

        return Skill::query()->shippedAs($key)->sole();
    }
}
