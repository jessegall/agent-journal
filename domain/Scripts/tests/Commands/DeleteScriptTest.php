<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsDomain;

#[Tests(DeleteScriptCommand::class)]
final class DeleteScriptTest extends EngineTestCase
{
    public function test_the_script_goes(): void
    {
        $script = $this->script();
        $this->recordEvents();

        $this->dispatch(new DeleteScriptCommand($this->actor()->getKey(), $script->id));

        $this->assertDatabaseCount('scripts', 0);
        $this->assertRaised(ScriptDeleted::class);
    }

    private function script(): ScriptResource
    {
        return $this->domain(ScriptsDomain::class)->create($this->actor(), new CreateScriptData('Review', "ON PromptSubmitted\n  YIELD \"Read the diff.\"\nEND\n"));
    }
}
