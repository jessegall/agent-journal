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

    public function test_a_text_with_a_mistake_is_refused_with_its_line(): void
    {
        $script = $this->script();

        JournalServer::tool(UpdateScriptTool::class, [
            'script' => $script->id,
            'source' => self::BROKEN,
        ])->assertHasErrors();

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'source' => $script->source,
        ]);
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted\n  SEND \"Read the diff.\"\nEND\n",
        ]));
    }
}
