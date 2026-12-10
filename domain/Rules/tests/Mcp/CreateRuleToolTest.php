<?php

declare(strict_types=1);

namespace Domain\Rules\Tests\Mcp;

use App\Engine\Mcp\JournalServer;
use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Rules\Mcp\Tools\CreateRuleTool;

#[Tests(CreateRuleTool::class)]
final class CreateRuleToolTest extends EngineTestCase
{
    public function test_a_rule_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateRuleTool::class, ['text' => 'Write plain English.'])->assertHasNoErrors();

        $this->assertDatabaseHas('rules', ['text' => 'Write plain English.']);
    }
}
