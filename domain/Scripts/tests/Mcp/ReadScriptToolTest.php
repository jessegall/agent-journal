<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Tests\Support\SeedsScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ReadScriptTool::class)]
final class ReadScriptToolTest extends EngineTestCase
{
    use SeedsScripts;

    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  NOTHING\nEND\n";

    public function test_a_script_is_read_with_its_source_and_its_problems(): void
    {
        $this->actor();

        $script = $this->script();

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])
            ->assertHasNoErrors()
            ->assertSee([$script->name, '"problems":[]'])
            ->assertDontSee('workingCopy');
    }
}
