<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Rules\Commands\CreateRule\CreateRuleCommand;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Mcp\Tools\UpdateRuleTool;
use Domain\Rules\Resources\RuleResource;

#[ToolTest(UpdateRuleTool::class)]
final class UpdateRuleToolTest extends EngineTestCase
{
    private const string SAMPLE_WRITE_SHORT_SENTENCES = 'Write short sentences.';

    public function test_the_rule_changes(): void
    {
        $rule = $this->rule();

        JournalServer::tool(UpdateRuleTool::class, [
            'rule' => $rule->id,
            'text' => self::SAMPLE_WRITE_SHORT_SENTENCES,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('rules', [
            'id' => $rule->id,
            'text' => self::SAMPLE_WRITE_SHORT_SENTENCES,
        ]);
    }

    private function rule(): RuleResource
    {
        $this->actor();

        return $this->dispatch(new CreateRuleCommand(CreateRuleData::new(text: 'Write plain English.')));
    }
}
