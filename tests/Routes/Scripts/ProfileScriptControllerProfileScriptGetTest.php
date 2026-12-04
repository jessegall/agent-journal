<?php

declare(strict_types=1);

namespace Tests\Routes\Scripts;

use App\Http\Controllers\ProfileScriptController;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the script editor of one profile; a user it is hidden from is refused.
 */
#[TestsRoute('GET', 'scripts.profile-script')]
final class ProfileScriptControllerProfileScriptGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_script_result_uses_the_profile_in_the_route(): void
    {
        $owner = $this->journal->owner()->installProfiles()->ownerUser();

        $this->actingAs($owner)
            ->get(route('scripts.profile-script', ['profile' => 'draft-test']).'?profile=ignored')
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component(ProfileScriptController::PAGE)
                ->where('profile', 'draft-test')
                ->missing('script')
                ->has('texts.loading')
                ->loadDeferredProps(fn (AssertableInertia $loaded) => $loaded
                    ->where('script.draft.profile', 'draft-test')
                    ->has('script.language')));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->parameters([
                'profile' => 'draft-test',
            ])
            ->hiddenFrom('Member');
    }
}
