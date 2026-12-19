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
use Domain\Scripts\Http\Pages\UserStorePage;
use Inertia\Testing\AssertableInertia;

#[PageTest(UserStorePage::class)]
final class UserStorePageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_settings_show_what_scripts_keep_for_you_and_not_for_an_agent(): void
    {
        $you = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Store'));

        $script = $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Counter',
                    source: "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n",
                ),
            ),
        );

        $data = SetScriptStoreValueData::new('visits', StoreValueData::from(['value' => 1]));

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($script->id), new Some($you->actorId()), None::create(), $data),
        );

        $this->dispatch(
            new SetScriptStoreValueCommand(new Some($script->id), new Some($agent->actorId), None::create(), $data),
        );

        $this->get(route('settings.store', 'scripts'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->where('panel.openKey', 'store')
            ->has('store.items', 1)
            ->where('store.items.0.whose', 'Counter')
            ->where('store.clear.href', route('settings.store.clear'))
            ->where('store.clear.method', 'post')
            ->where('store.clear.isDangerous', true)
            ->where('store.clear.only', ['store'])
            ->etc());
    }

    public function test_only_the_scripts_section_offers_the_stored_values_as_a_panel(): void
    {
        $this->actor();

        $this->get(route('settings.domains.show', 'scripts'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->missing('panel.openKey')
            ->where('panel.tabs.0.href', route('settings.store', 'scripts'))
            ->where('panel.tabs.0.label', __('scripts.pages.store.settings_label'))
            ->etc());

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.tabs', [])
            ->etc());

        $this->get(route('settings.domains.show', 'memory'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.tabs', [])
            ->etc());
    }

    public function test_the_stored_values_do_not_open_beside_another_domain(): void
    {
        $this->actor();
        $this->withExceptionHandling();

        $this->get(route('settings.store', 'memory'))->assertNotFound();
    }
}
