<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsStore;

#[Tests(UpdateScriptTool::class)]
final class UpdateScriptToolTest extends EngineTestCase
{
    private const string SAMPLE_CAREFUL_REVIEW = 'Careful review';

    public function test_the_script_changes(): void
    {
        $script = $this->script();

        JournalServer::tool(UpdateScriptTool::class, [
            'script' => $script->id,
            'name' => self::SAMPLE_CAREFUL_REVIEW,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('scripts', ['id' => $script->id, 'name' => self::SAMPLE_CAREFUL_REVIEW]);
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->domain(ScriptsStore::class)->create(CreateScriptData::from([
            'name' => 'Review',
            'source' => "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n",
        ]));
    }
}
