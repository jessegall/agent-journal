<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Pages;

use Domain\Profiles\Http\Pages\ProfilesIndexPage;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfilesIndexPage::class)]
final class ProfilesIndexPageTest extends EngineTestCase
{
    use SeedsOwnProfiles;

    public function test_the_profiles_show_newest_number_first(): void
    {
        $this->profile();

        $newest = $this->profile();

        $this->get('/profiles')->assertInertia(fn (AssertableInertia $page) => $page
            ->component('list/Index')
            ->where('frame.title', 'Profiles')
            ->has('results.items', 2)
            ->where('results.items.0.key', $newest->id));
    }

    public function test_the_page_and_its_empty_state_offer_its_new_action(): void
    {
        $this->actor();

        $this->get(route('profiles.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('landing.ways.0.line', __('profiles.landing.way_line'))
            ->where('frame.actions.primary.href', route('profiles.new'))
            ->where('frame.actions.primary.dialog', null)
            ->where('frame.forms', []));
    }
}
