<?php

declare(strict_types=1);

namespace Tests\Engine\States;

use App\Engine\Drivers\Enums\ToolType;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\Data\ToolConditionData;
use App\Engine\States\Data\ToolRuleData;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolRuleData::class)]
final class ToolRuleDataTest extends EngineTestCase
{
    public function test_the_text_names_the_tool_and_the_file_of_the_call(): void
    {
        $outside = ToolConditionData::everyTool()->changingOutside(['src']);
        $rule = ToolRuleData::deny($outside, ToolRuleData::TOOL_NAME.' may not change '.ToolRuleData::FILE);

        $call = new HookCall(
            'PreToolUse',
            [],
            ToolType::Journal,
            targetFiles: ['src/a.go', 'go.mod'],
            toolName: new Some('mcp__journal__files_write'),
        );

        $this->assertTrue($rule->appliesTo($call));
        $this->assertSame('files_write may not change go.mod', $rule->textFor($call)->get());
    }

    public function test_no_tools_of_the_journal_give_no_rule(): void
    {
        $this->assertSame([], ToolRuleData::denyJournalTools([], 'No.'));
        $this->assertCount(1, ToolRuleData::denyJournalTools(['tasks_create'], 'No.'));
    }

    public function test_a_stored_rule_reads_back_the_same(): void
    {
        $rules = [
            ToolRuleData::allow(ToolConditionData::ofTypes(ToolType::Agent)),
            ToolRuleData::deny(ToolConditionData::ofJournalTools(['tasks_create']), 'Read the skill first.'),
            ToolRuleData::stop('The turn was stopped.'),
            ToolRuleData::text('message:1@2', 'A message waits.'),
            ToolRuleData::folderPending('The working folder is still being made ready.'),
        ];

        foreach ($rules as $rule) {
            $stored = json_decode($rule->toJson(), true, flags: JSON_THROW_ON_ERROR);

            $this->assertSame($rule->toArray(), ToolRuleData::from($stored)->toArray());
        }
    }
}
