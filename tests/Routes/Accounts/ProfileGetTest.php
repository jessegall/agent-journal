<?php

declare(strict_types=1);

namespace Tests\Routes\Accounts;

use App\Http\Controllers\ProfilesController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens one profile.
 */
#[TestsRoute('GET', 'accounts.profile')]
final class ProfileGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_profile_named_is_read_beside_the_list(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.profile', ['profile' => 'main-agent']))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesController::PAGE)
                ->where('shown.key', 'main-agent')
                ->where('shown.isRetired', false)
                ->has('shown.tier')
                ->has('shown.rules.groups')
                ->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'main-agent',
            ])
            ->hiddenFrom('Member');
    }
}
