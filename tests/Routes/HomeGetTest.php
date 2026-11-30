<?php

declare(strict_types=1);

namespace Tests\Routes;

use App\Http\Controllers\Home\HomeController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The entry test of GET home: the owner reaches it, and the page is kept encrypted in the browser's history.
 */
#[TestsRoute('GET', 'home')]
final class HomeGetTest extends GuardedRouteEntryTestCase
{
    public function test_home_sends_its_windows_and_layouts(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->component(HomeController::PAGE)
                ->has('home.windows')
                ->has('home.layouts')
                ->etc(),
        );
    }

    public function test_the_owners_page_is_kept_encrypted_in_the_history(): void
    {
        $this->journal->owner()->installProfiles();

        $this->actingAs($this->journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $this->assertArrayHasKey('encryptHistory', $page->toArray()),
        );
    }

    public function test_home_schedules_independent_copies_and_account_notices(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $copy = 'window_web_activity__123456abcdef';
        $secondCopy = 'window_web_activity__abcdef123456';
        $notices = 'section_web_bar_accounts_notices';

        $this->actingAs($journal->ownerUser())->get(route('home'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->has('home')
                ->missing($copy)
                ->missing($notices)
                ->reloadOnly([$copy, $secondCopy], fn (AssertableInertia $same) => $same
                    ->where("{$copy}.status", 'ready')
                    ->where("{$copy}.data.key", 'web.activity~123456abcdef')
                    ->where("{$copy}.data.props.items", [])
                    ->where("{$secondCopy}.data.key", 'web.activity~abcdef123456')
                    ->where("{$secondCopy}.data.props.items", [])
                    ->missing('home')
                    ->missing($notices))
                ->loadDeferredProps($notices, fn (AssertableInertia $later) => $later
                    ->where("{$notices}.status", 'ready')
                    ->where("{$notices}.data.renderer", 'accounts:profiles/pages/accounts/AccountNotices')
                    ->missing($copy)
                    ->missing('home'))
                ->reload(
                    only: ['window_web_terminal', 'window_web_activity__invalid'],
                    callback: fn (AssertableInertia $forged) => $forged
                        ->missing('window_web_terminal')
                        ->missing('window_web_activity__invalid'),
                ),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
