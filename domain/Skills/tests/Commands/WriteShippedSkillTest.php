<?php

declare(strict_types=1);

namespace Domain\Skills\Tests\Commands;

use Domain\Skills\Commands\WriteShippedSkill\WriteShippedSkillCommand;
use Domain\Skills\Data\CreateSkillData;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Events\SkillShippedPartsChanged;
use Domain\Skills\Models\Skill;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(WriteShippedSkillCommand::class)]
final class WriteShippedSkillTest extends EngineTestCase
{
    public function test_a_shipped_skill_is_written_once_and_follows_its_text_from_then_on(): void
    {
        $this->actor();

        $this->ship('Read the map first.');

        $written = Skill::query()->shippedAs('trial')->sole();

        $this->recordEvents();

        $this->ship('Read the map first.');
        $this->assertNotRaised(SkillShippedPartsChanged::class);

        $this->ship('Read the route first.');
        $this->assertRaised(SkillShippedPartsChanged::class);

        $changed = Skill::query()->shippedAs('trial')->sole();

        $this->assertSame($written->id, $changed->id);
        $this->assertSame('Read the route first.', $changed->body);
    }

    /**
     * Writes the shipped skill with the body.
     */
    private function ship(string $body): void
    {
        $skill = CreateSkillData::new(name: 'Trial', description: 'Read first.', body: $body);

        $this->dispatch(new WriteShippedSkillCommand(ShippedSkillData::new('trial', $skill)));
    }
}
