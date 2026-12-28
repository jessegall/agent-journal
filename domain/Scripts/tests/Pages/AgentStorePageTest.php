<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Events\ScriptEvent;
use Domain\Scripts\Events\ScriptStoreValueEvent;
use Domain\Scripts\Http\Pages\AgentStorePage;
use Domain\Scripts\Models\Script;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(AgentStorePage::class)]
final class AgentStorePageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_page_of_an_agent_shows_what_three_scripts_keep_for_it(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Store'));

        foreach (['First', 'Second', 'Third'] as $name) {
            $binding = None::create();

            $createData = CreateScriptData::new(
                name: $name,
                source: "ACTOR STORE stops = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
            );

            $script = $this->dispatch(
                new CreateScriptCommand(
                    $binding,
                    $createData,
                ),
            );

            $data = SetScriptStoreValueData::new('stops', StoreValueData::from(['value' => 1]));

            $this->dispatch(
                new SetScriptStoreValueCommand(new Some($script->id), new Some($agent->actorId), None::create(), $data),
            );
        }

        $this->get(route('agents.store', ['agent' => $agent->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'store')
            ->has('store.items', 3)
            ->where('store.items.0.owner', 'Third')
            ->etc());
    }

    public function test_the_store_is_a_tab_only_for_who_may_open_it(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Store'));
        $store = route('agents.store', ['agent' => $agent->id]);
        $address = route('agents.show', ['agent' => $agent->id]);

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->where('panel.tabs.0.href', $store));
        $this->get($store)->assertOk();

        $this->actor();

        $this->get($address)->assertInertia(fn (AssertableInertia $page) => $page->where('panel.tabs', []));
        $this->withExceptionHandling()->get($store)->assertNotFound();
    }

    public function test_the_store_listens_only_to_this_actors_values_and_listed_scripts(): void
    {
        $this->actor();
        $account = $this->codexAccount('Store');
        $agent = $this->agentOn($account);
        $other = $this->agentOn($account);
        $source = "ACTOR STORE stops = 0\n\nON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";
        $script = $this->scriptOf('Visible', $source);
        $otherScript = $this->scriptOf('Other', $source);
        $this->storeValueOf($script->id, $agent->actorId);
        $this->storeValueOf($otherScript->id, $other->actorId);

        $events = $this->storeEventsOf($agent->id);
        $ownActor = DataResolver::broadcastNameAt(ScriptStoreValueEvent::class, RecordReference::toActor($agent->actorId));
        $otherActor = DataResolver::broadcastNameAt(ScriptStoreValueEvent::class, RecordReference::toActor($other->actorId));
        $ownScript = DataResolver::broadcastNameAt(ScriptEvent::class, RecordReference::to(Script::class, $script->id));
        $otherScriptEvent = DataResolver::broadcastNameAt(ScriptEvent::class, RecordReference::to(Script::class, $otherScript->id));

        $this->assertContains($ownActor, $events);
        $this->assertNotContains($otherActor, $events);
        $this->assertContains($ownScript, $events);
        $this->assertNotContains($otherScriptEvent, $events);
        $this->assertNotContains(DataResolver::broadcastNameOf(ScriptEvent::class), $events);
    }

    /**
     * A value for the actor in the named script.
     */
    private function storeValueOf(string $scriptId, string $actorId): void
    {
        $data = SetScriptStoreValueData::new('stops', StoreValueData::from(['value' => 1]));

        $this->dispatch(new SetScriptStoreValueCommand(new Some($scriptId), new Some($actorId), None::create(), $data));
    }

    /**
     * Creates a script with the source.
     */
    private function scriptOf(string $name, string $source): ScriptResource
    {
        return $this->dispatch(new CreateScriptCommand(None::create(), CreateScriptData::new(name: $name, source: $source)));
    }

    /**
     * The events that reload this agent's Store panel.
     *
     * @return list<string>
     */
    private function storeEventsOf(string $agentId): array
    {
        $page = $this->get(route('agents.store', ['agent' => $agentId]))->viewData('page');

        return array_merge(...array_column($page['liveProps']['store']['listeners'], 'events'));
    }
}
