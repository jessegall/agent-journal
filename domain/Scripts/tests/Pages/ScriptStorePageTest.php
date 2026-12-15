<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\SetScriptStoreValue\SetScriptStoreValueCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\SetScriptStoreValueData;
use Domain\Scripts\Http\Pages\ScriptStorePage;
use Domain\Scripts\ScriptsApi;
use Inertia\Testing\AssertableInertia;
use PhpOption\None;
use PhpOption\Some;

#[PageTest(ScriptStorePage::class)]
final class ScriptStorePageTest extends EngineTestCase
{
    public function test_the_values_a_script_keeps_show_with_a_shared_one_last(): void
    {
        $actor = $this->actor();

        $script = $this->domain(ScriptsApi::class)->create(CreateScriptData::from([
            'name' => 'Counting',
            'source' => "GLOBAL STORE reviews = 0\n\nON Journal.Agents.Hooks.StopRequested\n  STOP\nEND\n",
        ]));

        $this->dispatch(new SetScriptStoreValueCommand(new Some($script->id), new Some($actor->getKey()), None::create(), self::valueOf('stops', 3)));
        $this->dispatch(new SetScriptStoreValueCommand(new Some($script->id), None::create(), None::create(), self::valueOf('runs', 7)));
        $this->dispatch(new SetScriptStoreValueCommand(None::create(), None::create(), None::create(), self::valueOf('reviews', 2)));

        $this->get(route('scripts.store', ['script' => $script->id]))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('panel.openKey', 'store')
            ->has('store.items', 3)
            ->where('store.items.2.name', 'reviews')
            ->has('store.items.2.clearHref')
            ->etc());
    }

    /**
     * The value of a store under the name.
     */
    private static function valueOf(string $name, int $value): SetScriptStoreValueData
    {
        return SetScriptStoreValueData::from([
            'name' => $name,
            'value' => [
                'value' => $value,
            ],
        ]);
    }
}
