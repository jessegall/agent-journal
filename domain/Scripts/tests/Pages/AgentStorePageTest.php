<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Data\StoreValueData;
use Domain\Scripts\Http\Pages\AgentStorePage;
use Inertia\Testing\AssertableInertia;

#[PageTest(AgentStorePage::class)]
final class AgentStorePageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_page_of_an_agent_shows_what_three_scripts_keep_for_it(): void
    {
        $this->actor();

        $agent = $this->agentOn($this->codexAccount('Store'));

        foreach (['First', 'Second', 'Third'] as $name) {
            $binding = None::create();

            $createScriptData = CreateScriptData::new(
                name: $name,
                source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
            );

            $script = $this->dispatch(
                new CreateScriptCommand(
                    $binding,
                    $createScriptData,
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
            ->where('store.items.0.whose', 'First')
            ->etc());
    }
}
