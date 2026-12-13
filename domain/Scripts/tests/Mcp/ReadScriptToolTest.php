<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Mcp;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use App\Mcp\JournalServer;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Mcp\Tools\ReadScriptTool;
use Domain\Scripts\Tests\Support\SeedsScripts;

#[Tests(ReadScriptTool::class)]
final class ReadScriptToolTest extends EngineTestCase
{
    use SeedsScripts;

    private const string BROKEN = "ON PromptSubmitted\n  NOTHING\nEND\n";

    public function test_a_script_is_read_with_its_source_and_the_language(): void
    {
        $this->actor();

        $script = $this->script();

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])
            ->assertHasNoErrors()
            ->assertSee([$script->name, '"problems":[]', 'PromptSubmitted']);
    }

    public function test_the_problem_in_the_working_copy_is_named_with_its_line(): void
    {
        $this->actor();

        $script = $this->script();

        $this->dispatch(new UpdateScriptCommand($script->id, UpdateScriptData::from(['workingCopy' => self::BROKEN])));

        JournalServer::tool(ReadScriptTool::class, ['script' => $script->id])->assertSee('"line":2');
    }
}
