<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Events\ScriptCreated;
use Domain\Scripts\Exceptions\ScriptRefused;

#[Tests(CreateScriptCommand::class)]
final class CreateScriptTest extends EngineTestCase
{
    public function test_a_script_that_reads_is_saved(): void
    {
        $this->recordEvents();
        $source = "ON PromptSubmitted\n  IF hook.prompt.text == \"review\"\n    YIELD \"Read the diff.\"\n  END\nEND\n";

        $script = $this->dispatch(new CreateScriptCommand($this->actor()->getKey(), CreateScriptData::from([
            'name' => 'Review',
            'source' => $source,
        ])));

        $this->assertSame('Review', $script->name);
        $this->assertRaised(ScriptCreated::class);
    }

    public function test_a_script_that_does_not_read_is_refused_with_its_line(): void
    {
        $data = CreateScriptData::from([
            'name' => 'Broken',
            'source' => "ON PromptSubmitted\n  YIELD \"Read the diff.\"\n",
        ]);

        $command = new CreateScriptCommand($this->actor()->getKey(), $data);

        $this->assertThrows(fn () => $this->dispatch($command), ScriptRefused::class);
        $this->assertDatabaseCount('scripts', 0);
    }

    public function test_a_script_naming_what_the_journal_does_not_have_is_refused(): void
    {
        $authenticatedActorId = $this->actor()->getKey();

        $unknownData = CreateScriptData::from([
            'name' => 'Dirty',
            'source' => "ON STOP\n  REQUIRE NOT workspace.dirty\nEND\n",
        ]);

        $runData = CreateScriptData::from(['name' => 'Run', 'source' => "ON STOP\n  RUN tests\nEND\n"]);

        $this->assertThrows(fn () => $this->dispatch(new CreateScriptCommand($authenticatedActorId, $unknownData)), ScriptRefused::class);
        $this->assertThrows(fn () => $this->dispatch(new CreateScriptCommand($authenticatedActorId, $runData)), ScriptRefused::class);
    }

    public function test_a_blank_name_is_refused(): void
    {
        $command = new CreateScriptCommand($this->actor()->getKey(), CreateScriptData::from([
            'name' => '  ',
            'source' => "ON STOP\nEND\n",
        ]));

        $this->assertThrows(fn () => $this->dispatch($command), ScriptRefused::class);
    }
}
