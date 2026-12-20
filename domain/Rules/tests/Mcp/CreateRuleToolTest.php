<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Rules\Mcp\Tools\CreateRuleTool;
use Tests\Support\Attributes\ToolTest;
use Tests\Support\EngineTestCase;

#[ToolTest(CreateRuleTool::class)]
final class CreateRuleToolTest extends EngineTestCase
{
    private const string SAMPLE_WRITE_PLAIN_ENGLISH = 'Write plain English.';

    public function test_a_rule_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateRuleTool::class, ['text' => self::SAMPLE_WRITE_PLAIN_ENGLISH])->assertHasNoErrors();

        $this->assertDatabaseHas('rules', ['text' => self::SAMPLE_WRITE_PLAIN_ENGLISH]);
    }
}
