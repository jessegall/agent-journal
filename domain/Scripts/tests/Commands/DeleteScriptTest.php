<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\DeleteScript\DeleteScriptCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Events\ScriptDeleted;
use Domain\Scripts\Resources\ScriptResource;
use Domain\Scripts\ScriptsApi;

#[CommandTest(DeleteScriptCommand::class)]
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
            'source' => "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
        ]));
    }

    public function test_a_shared_store_value_stays_when_one_of_its_two_scripts_goes(): void
    {
        $this->actor();

        $source = "GLOBAL STORE reviews = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";

        $first = $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'First',
            'source' => $source,
        ]));

        $this->domain(ScriptsApi::class)->create(CreateScriptData::from(['name' => 'Second', 'source' => $source]));

        $data = SetScriptStoreValueData::from([
            'name' => 'reviews',
            'value' => [
                'value' => 4,
            ],
        ]);

        $this->dispatch(new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), $data));
        $this->dispatch(new DeleteScriptCommand($first->id));

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => null,
            'name' => 'reviews',
            'value' => '{"value":4}',
        ]);
    }
}
