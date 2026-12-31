<?php

declare(strict_types=1);

namespace Tests\Skills;

use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Shipping\ShippedSkillReader;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ShippedSkillReader::class)]
final class ShippedSkillReaderTest extends EngineTestCase
{
    public function test_a_skill_a_tool_asks_for_is_read_before_that_tool(): void
    {
        $skills = $this->app->make(ShippedSkillReader::class)->all();
        $subagents = array_find($skills, static fn (ShippedSkillData $skill): bool => $skill->key === 'subagents');

        $this->assertContains([
            'tool' => 'agents_dispatch',
            'key' => 'tool.before',
            'builtIn' => true,
        ], $subagents->triggers);
    }
}
