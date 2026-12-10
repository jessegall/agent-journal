<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use App\Http\Navigation\Enums\Icon;
use Domain\Profiles\Http\Layouts\Profiles\ProfilesPageLayout;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Fixtures\Profiles\TestProposal;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the profiles.
 */
#[TestsRoute('GET', 'accounts.profiles')]
final class ProfilesControllerProfilesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_sends_the_profiles_and_reads_none(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $journal->activatedProfile(TestProposal::of(TestProposal::profile('writer')));

        $this->actingAs($journal->ownerUser())->get(route('accounts.profiles'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesPageLayout::COMPONENT)
                ->where('results.items', fn (Collection $records) => $records->pluck('key')->contains('writer'))
                ->where('results.items.0.icon', Icon::Profiles->value)
                ->missing('target')
                ->missing('frame.slotComponent'),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles()->user('Member');

        return RouteCall::as(Caller::User)
            ->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...parent::bootedDomains());
    }
}
