<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;

#[Tests(DeleteScriptCommand::class)]
final class DeleteScriptTest extends EngineTestCase
{
    public function test_the_script_goes(): void
    {
        $script = $this->script();

        $this->recordEvents();

        $this->dispatch(new DeleteScriptCommand($script->id));

        $this->assertDatabaseCount('scripts', 0);
        $this->assertRaised(ScriptDeleted::class);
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
