<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Tests\Support\SeedsScripts;

#[ToolTest(ReadScriptTool::class)]
final class ReadScriptToolTest extends EngineTestCase
{
    use SeedsScripts;

    /**
     * The broken.
     */
    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  NOTHING\nEND\n";

    public function test_a_script_is_read_with_its_source_and_its_problems(): void
    {
        $this->actor();

        $script = $this->script();

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])
            ->assertHasNoErrors()
            ->assertSee([$script->name, '"problems":[]']);
    }
}
