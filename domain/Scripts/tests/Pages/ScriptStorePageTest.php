<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValue\DeleteScriptStoreValueCommand;
use Domain\Scripts\Commands\DeleteScriptStoreValues\DeleteScriptStoreValuesCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Http\Pages\ScriptStorePage;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptStorePage::class)]
final class ScriptStorePageTest extends EngineTestCase
{
    public function test_the_values_a_script_keeps_show_with_a_shared_one_last(): void
    {
        $actor = $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Counting',
                    source: "GLOBAL STORE reviews = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                new Some($actor->actorId()),
                None::create(),
                self::valueOf('stops', 3),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                None::create(),
                None::create(),
                self::valueOf('runs', 7),
            ),
        );

        $shared = $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), self::valueOf('reviews', 2)),
        );

        $this->get(
            route('scripts.store', ['script' => $script->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'store')
            ->has('store.items', 3)
            ->where('store.items.2.name', 'reviews')
            ->where(
                'store.clear.href',
                ReaderActionAddress::of(
                    DeleteScriptStoreValuesCommand::class,
                    $script->id,
                    ['notice' => __('scripts.store_panel.cleared')],
                ),
            )
            ->where('store.clear.isDangerous', true)
            ->where('store.clear.only', ['store'])
            ->has('store.clear.confirm')
            ->where(
                'store.items.2.clear.href',
                ReaderActionAddress::of(
                    DeleteScriptStoreValueCommand::class,
                    $shared->id,
                    ['notice' => __('scripts.store_panel.shared_cleared')],
                ),
            )
            ->where('store.items.2.clear.isDangerous', true)
            ->where('store.items.2.clear.only', ['store'])
            ->where('store.items.2.clear.confirm', __('scripts.store_panel.clear_shared_question', [
                'name' => 'reviews',
                'scripts' => 'Counting',
            ]))
            ->missing('store.items.0.clear')
            ->etc());
    }

    public function test_a_script_without_a_shared_store_lists_no_shared_value(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Plain',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), self::valueOf('reviews', 2)),
        );

        $this->get(
            route('scripts.store', ['script' => $script->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->has('store.items', 0)
            ->etc());
    }

    public function test_the_store_loads_again_for_another_script_only_with_a_shared_value(): void
    {
        $this->actor();

        $hook = "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";
        $sharing = $this->scriptOf('Counting', "GLOBAL STORE reviews = 0\n\n{$hook}");
        $plain = $this->scriptOf('Plain', $hook);
        $everyScript = DataResolver::broadcastNameOf(ScriptEvent::class);

        $this->assertContains($everyScript, $this->storeEventsOf($sharing));
        $this->assertNotContains($everyScript, $this->storeEventsOf($plain));

        $itself = DataResolver::broadcastNamesAt([ScriptEvent::class], [RecordReference::to(Script::class, $plain->id)]);

        $this->assertSame($itself, array_values(array_intersect($this->storeEventsOf($plain), $itself)));
    }

    public function test_the_clear_of_a_shared_value_runs_through_the_action_address_and_clears_it(): void
    {
        $this->actor();

        $shared = $this->dispatch(
            new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), self::valueOf('reviews', 2)),
        );

        $address = ReaderActionAddress::of(
            DeleteScriptStoreValueCommand::class,
            $shared->id,
            ['notice' => __('scripts.store_panel.shared_cleared')],
        );

        $this->post($address)->assertRedirect();

        $this->assertDatabaseCount('script_store_values', 0);
    }

    public function test_the_clear_store_action_clears_the_values_of_the_script(): void
    {
        $this->actor();

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Counting',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                None::create(),
                None::create(),
                self::valueOf('runs', 7),
            ),
        );

        $this->post(ReaderActionAddress::of(DeleteScriptStoreValuesCommand::class, $script->id))->assertRedirect();

        $this->assertDatabaseMissing('script_store_values', ['script_id' => $script->id]);
    }

    public function test_a_text_value_shows_its_accents_slashes_and_quotes_as_written(): void
    {
        $this->actor();

        $script = $this->scriptOf('Paths', "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n");

        $this->dispatch(
            new SetScriptStoreValueCommand(
                new Some($script->id),
                None::create(),
                None::create(),
                SetScriptStoreValueData::new('page', StoreValueData::from(['value' => 'Café /chats "home"'])),
            ),
        );

        $this->get(
            route('scripts.store', ['script' => $script->id]),
        )->assertInertia(fn (AssertableInertia $page) => $page
            ->where('store.items.0.value', 'Café /chats "home"')
            ->etc());
    }

    /**
     * The value of a store under the name.
     */
    private static function valueOf(string $name, int $value): SetScriptStoreValueData
    {
        return SetScriptStoreValueData::new($name, StoreValueData::from(['value' => $value]));
    }

    /**
     * Creates a script with the source.
     */
    private function scriptOf(string $name, string $source): ScriptResource
    {
        return $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: $name, source: $source)));
    }

    /**
     * The events that load the store of the script again.
     *
     * @return list<string>
     */
    private function storeEventsOf(ScriptResource $script): array
    {
        $page = $this->get(route('scripts.store', ['script' => $script->id]))->viewData('page');

        return array_merge(...array_column($page['liveProps']['store']['listeners'], 'events'));
    }
}
