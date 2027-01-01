<?php

declare(strict_types=1);

namespace Tests\Skills;

use App\Engine\Drivers\Contracts\ToolIndex;
use Domain\Skills\Data\ShippedSkillData;
use Domain\Skills\Shipping\ShippedSkillReader;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject('domain/Toolkits/resources/skills/browser/SKILL.md')]
final class BrowserSkillTest extends EngineTestCase
{
    public function test_the_skill_ships_and_no_agent_has_to_read_it_at_every_start(): void
    {
        $skills = $this->app->make(ShippedSkillReader::class)->all();
        $browser = array_find($skills, static fn (ShippedSkillData $skill): bool => $skill->key === 'browser');

        $this->assertSame('Browser', $browser->skill->name);
        $this->assertFalse($browser->skill->isRequired);
    }

    #[TestWith(['screenshots_create'])]
    #[TestWith(['processes_start'])]
    #[TestWith(['processes_stop'])]
    #[TestWith(['uploads_create'])]
    public function test_each_tool_the_skill_names_is_one_of_the_journal(string $tool): void
    {
        $text = file_get_contents(base_path('domain/Toolkits/resources/skills/browser/SKILL.md'));

        $this->assertStringContainsString("`{$tool}`", $text);
        $this->assertContains($tool, $this->app->make(ToolIndex::class)->names());
    }
}
