<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\ToolTest;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Mcp\Tools\DeleteScriptTool;
use Domain\Scripts\Resources\ScriptResource;

#[ToolTest(DeleteScriptTool::class)]
final class DeleteScriptToolTest extends EngineTestCase
{
    public function test_the_script_goes(): void
    {
        $script = $this->script();

        JournalServer::tool(DeleteScriptTool::class, ['script' => $script->id])->assertHasNoErrors();

        $this->assertDatabaseMissing('scripts', ['id' => $script->id]);
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Review',
                    source: "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
                ),
            ),
        );
    }
}
