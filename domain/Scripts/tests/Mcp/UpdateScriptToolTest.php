<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Mcp\JournalServer;
use Domain\Scripts\Mcp\Tools\UpdateScriptTool;
use Domain\Scripts\Tests\Support\SeedsOwnScripts;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateScriptTool::class)]
final class UpdateScriptToolTest extends EngineTestCase
{
    use SeedsOwnScripts;

    private const string NEW_NAME = 'Careful review';

    private const string BROKEN = "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  NOTHING\nEND\n";

    public function test_the_script_changes(): void
    {
        $script = $this->script();

        JournalServer::tool(UpdateScriptTool::class, [
            'script' => $script->id,
            'name' => self::NEW_NAME,
        ])->assertHasNoErrors();

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'name' => self::NEW_NAME,
        ]);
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
}
