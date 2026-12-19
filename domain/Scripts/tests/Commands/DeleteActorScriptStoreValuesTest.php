<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteActorScriptStoreValues\DeleteActorScriptStoreValuesCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;

#[CommandTest(DeleteActorScriptStoreValuesCommand::class)]
final class DeleteActorScriptStoreValuesTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_clearing_one_agent_leaves_the_counts_of_another_agent(): void
    {
        $this->actor();

        $cleared = $this->agentOn($this->codexAccount('Cleared'));
        $kept = $this->agentOn($this->codexAccount('Kept'));

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Counting',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $data = SetScriptStoreValueData::new('stops', StoreValueData::from(['value' => 2]));

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($script->id), new Some($cleared->actorId), None::create(), $data),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($script->id), new Some($kept->actorId), None::create(), $data),
        );

        $this->dispatch(new DeleteActorScriptStoreValuesCommand($cleared->actorId));

        $this->assertDatabaseMissing('script_store_values', ['actor_id' => $cleared->actorId]);

        $this->assertDatabaseHas('script_store_values', [
            'actor_id' => $kept->actorId,
            'value' => '{"value":2}',
        ]);
    }
}
