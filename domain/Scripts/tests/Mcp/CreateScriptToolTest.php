<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\CreateScriptTool;

#[Tests(CreateScriptTool::class)]
final class CreateScriptToolTest extends EngineTestCase
{
    public function test_a_script_is_created(): void
    {
        $this->actor();

        JournalServer::tool(CreateScriptTool::class, [
            'name' => 'Review',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  YIELD \"Stop.\"\nEND\n",
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('scripts', ['name' => 'Review']);
    }
}
