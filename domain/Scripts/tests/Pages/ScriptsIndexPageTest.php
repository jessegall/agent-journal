<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Pages;

use Domain\Scripts\Http\Pages\ScriptsIndexPage;
use Domain\Scripts\Tests\Support\SeedsOwnScripts;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ScriptsIndexPage::class)]
final class ScriptsIndexPageTest extends EngineTestCase
{
    use SeedsOwnScripts;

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

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('scripts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('scripts.landing.way_line'))
            ->where('frame.actions.primary.href', route('scripts.new')));
    }
}
