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
 * The owner opens the profiles.
 */
#[TestsRoute('GET', 'accounts.profiles')]
final class ProfilesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_sends_the_profiles_and_reads_none(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.profiles'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesController::PAGE)
                ->where('profiles', fn ($profiles) => collect($profiles)->contains('key', 'main-agent'))
                ->where('shown', null),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }
}
