<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Commands;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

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

    public function test_what_the_script_keeps_for_somebody_else_stays_when_another_user_clears_it(): void
    {
        $other = $this->newActor();
        $viewer = $this->actor();
        $scriptId = $this->createScript('Counts');

        foreach ([$other, $viewer] as $kept) {
            $this->dispatch(
                new SetScriptStoreValueCommand(
                    new Some($scriptId),
                    new Some($kept->actorId()),
                    None::create(),
                    self::valueOf('stops'),
                ),
            );
        }

        $this->dispatch(new DeleteScriptStoreValuesCommand($scriptId));

        $this->assertDatabaseCount('script_store_values', 1);
        $this->assertDatabaseHas('script_store_values', ['script_id' => $scriptId, 'actor_id' => $other->actorId()]);
    }

    /**
     * Saves a script of the name and gives its id.
     */
    private function createScript(string $name): string
    {
        $data = CreateScriptData::new(
            name: $name,
            source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
        );

        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                $data,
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
