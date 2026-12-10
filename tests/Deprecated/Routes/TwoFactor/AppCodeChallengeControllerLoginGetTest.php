<?php

declare(strict_types=1);

namespace Tests\Deprecated\Routes\TwoFactor;

use App\Deprecated\Http\Pages\Login\AppCodeChallengePage;
use Inertia\Testing\AssertableInertia;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A sign-in waiting for its second code shows the app code step; without one waiting, it leads to sign-in.
 */
#[TestsRoute('GET', 'two-factor.login')]
final class AppCodeChallengeControllerLoginGetTest extends GuardedRouteEntryTestCase
{
    public function test_without_a_waiting_sign_in_it_leads_to_sign_in(): void
    {
        $this->journal->user('Ada');

        $this->get(route('two-factor.login'))->assertRedirect(route('login'));
    }

    public function test_the_step_requests_the_apps_code(): void
    {
        $this->journal->user('Ada');

        $this->withSession(['login.id' => $this->journal->userCalled('Ada')->id])->get(route('two-factor.login'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(AppCodeChallengePage::COMPONENT)
                ->where('layout.title', 'Enter your code')
                ->where('switchLabel', 'Use a backup code')
                ->where('header.title', 'Your journal')
                ->etc());
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->user('Ada');
        $this->withSession(['login.id' => $journal->userCalled('Ada')->id]);

        return RouteCall::as(Caller::Guest);
    }
}
