<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Http\Pages\UserStorePage;
use Domain\Scripts\ScriptsApi;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;
use PhpOption\Some;

#[PageTest(UserStorePage::class)]
final class UserStorePageTest extends EngineTestCase
{
    use SeedsAccounts;

    public function test_the_settings_show_what_scripts_keep_for_you_and_not_for_an_agent(): void
    {
        $you = $this->actor();
        $agent = $this->agentOn($this->codexAccount('Store'));

        $script = $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Counter',
            'source' => "ON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ]));

        $data = SetScriptStoreValueData::from([
            'name' => 'visits',
            'value' => [
                'value' => 1,
            ],
        ]);

        $this->dispatch(new SetScriptStoreValueCommand(new Some($script->id), new Some($you->getKey()), None::create(), $data));
        $this->dispatch(new SetScriptStoreValueCommand(new Some($script->id), new Some($agent->actorId), None::create(), $data));

        $this->get(route('settings.store'))->assertInertia(fn (AssertableInertia $page) => $page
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

    public function test_the_settings_alone_offer_the_store_as_a_panel(): void
    {
        $this->actor();

        $this->get(route('settings'))->assertInertia(fn (AssertableInertia $page) => $page
            ->component('settings/Index')
            ->missing('panel.openKey')
            ->where('panel.tabs.0.href', route('settings.store'))
            ->etc());
    }
}
