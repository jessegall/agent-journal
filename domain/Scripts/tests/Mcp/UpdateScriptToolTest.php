<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;

#[Tests(UpdateScriptTool::class)]
final class UpdateScriptToolTest extends EngineTestCase
{
    private const string SAMPLE_CAREFUL_REVIEW = 'Careful review';

    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted\n  NOTHING\nEND\n";

    public function test_the_script_changes(): void
    {
        $script = $this->script();

        JournalServer::tool(UpdateScriptTool::class, [
            'script' => $script->id,
            'name' => self::SAMPLE_CAREFUL_REVIEW,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'name' => self::SAMPLE_CAREFUL_REVIEW]);
    }

    public function test_only_the_working_copy_changes_and_its_problems_come_back(): void
    {
        $script = $this->script();

        JournalServer::tool(UpdateScriptTool::class, [
            'script' => $script->id,
            'workingCopy' => self::BROKEN,
        ])->assertHasNoErrors()->assertSee('"line":2');

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $script->source,
            'working_copy' => self::BROKEN,
        ]);
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }
}
