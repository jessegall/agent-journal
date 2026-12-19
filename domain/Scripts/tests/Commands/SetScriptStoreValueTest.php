<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;

#[CommandTest(SetScriptStoreValueCommand::class)]
final class SetScriptStoreValueTest extends EngineTestCase
{
    public function test_a_store_gets_its_first_value_and_then_a_new_one(): void
    {
        $actor = $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Count',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $first = $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                new Some($actor->actorId()),
                None::create(),
                self::valueOf(1),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                new Some($actor->actorId()),
                new Some($first->id),
                self::valueOf(2),
            ),
        );

        $this->assertDatabaseCount('script_store_values', 1);

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => $script->id,
            'actor_id' => $actor->actorId(),
            'value' => '{"value":2}',
        ]);
    }

    public function test_a_store_of_the_script_alone_keeps_no_actor(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Count',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($script->id), None::create(), None::create(), self::valueOf(1)),
        );

        $this->assertDatabaseHas('script_store_values', [
            'script_id' => $script->id,
            'actor_id' => null,
        ]);
    }

    /**
     * The value 'stops' gets.
     */
    private static function valueOf(int $value): SetScriptStoreValueData
    {
        return SetScriptStoreValueData::new('stops', StoreValueData::from(['value' => $value]));
    }
}
