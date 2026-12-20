<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\CommandTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;

#[CommandTest(DeleteScriptStoreValuesCommand::class)]
final class DeleteScriptStoreValuesTest extends EngineTestCase
{
    public function test_clear_store_empties_the_script_while_another_script_keeps_its_values(): void
    {
        $actor = $this->actor();
        $scriptId = $this->createScript('Cleared');
        $kept = $this->createScript('Kept');

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($scriptId),
                new Some($actor->actorId()),
                None::create(),
                self::valueOf('stops'),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($scriptId), None::create(), None::create(), self::valueOf('runs')),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($kept), None::create(), None::create(), self::valueOf('runs')),
        );

        $this->dispatch(new DeleteScriptStoreValuesCommand($scriptId));

        $this->assertDatabaseMissing('script_store_values', ['script_id' => $scriptId]);
        $this->assertDatabaseHas('script_store_values', ['script_id' => $kept]);
    }

    /**
     * Saves a script of the name and gives its id.
     */
    private function createScript(string $name): string
    {
        $binding = None::create();

        $createScriptData = CreateScriptData::new(
            name: $name,
            source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
        );

        return $this->dispatch(
            new CreateScriptCommand(
                $binding,
                $createScriptData,
            ),
        )
            ->id;
    }

    /**
     * The value 1 of a store under the name.
     */
    private static function valueOf(string $name): SetScriptStoreValueData
    {
        return SetScriptStoreValueData::new($name, StoreValueData::from(['value' => 1]));
    }
}
