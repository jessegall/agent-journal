<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use App\Engine\Options\None;
use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Resources\ScriptResource;
use Inertia\Testing\AssertableInertia;

#[PageTest(ScriptsIndexPage::class)]
final class ScriptsIndexPageTest extends EngineTestCase
{
    public function test_the_scripts_show_newest_first(): void
    {
        $this->script();

        $newest = $this->script();

        $this->get('/scripts')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Scripts')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    private function script(): ScriptResource
    {
        $this->actor();

        return $this->dispatch(
            new CreateScriptCommand(
                None::create(),
                CreateScriptData::new(
                    name: 'Review',
                    source: "ON Journal.Agents.Hooks.PromptSubmitted AS hook\n  SEND \"Read the diff.\"\nEND\n",
                ),
            ),
        );
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('scripts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('scripts.landing.way_line'))
            ->where('frame.actions.primary.href', route('scripts.new')));
    }
}
