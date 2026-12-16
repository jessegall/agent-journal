<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Rules\Data\CreateRuleData;
use Domain\Rules\Mcp\Tools\IndexRulesTool;
use Domain\Rules\RulesApi;

#[ToolTest(IndexRulesTool::class)]
final class IndexRulesToolTest extends EngineTestCase
{
    public function test_the_rules_come_a_page_at_a_time_newest_first_and_a_filter_narrows_them(): void
    {
        $this->actor();

        foreach ([
            'Speed',
            'Plainness',
        ] as $text) {
            $this->domain(RulesApi::class)->create(CreateRuleData::from(['text' => $text]));
        }

        JournalServer::tool(IndexRulesTool::class, ['page_size' => 1])
            ->assertSee(['"text":"Plainness"', '"total":2'])
            ->assertDontSee('"text":"Speed"');

        JournalServer::tool(IndexRulesTool::class, ['filter' => 'active'])->assertSee('"total":0');
        JournalServer::tool(IndexRulesTool::class, ['filter' => 'proposed'])->assertSee('"total":2');
    }
}
