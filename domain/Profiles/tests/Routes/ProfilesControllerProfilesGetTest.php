<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Routes;

use Domain\Profiles\Http\Layouts\Profiles\ProfilesPageLayout;
use App\Http\Navigation\Enums\Icon;
use App\Profiles\Data\ProfileBase;
use Illuminate\Support\Collection;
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
final class ProfilesControllerProfilesGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_sends_the_profiles_and_reads_none(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.profiles'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesPageLayout::COMPONENT)
                ->where('layout.items', fn (Collection $records) => $records->pluck('key')->contains('agent'))
                ->where('layout.items.0.icon', Icon::Profiles->value)
                ->missing('target')
                ->missing('layout.slotComponent'),
        );
    }

    public function test_the_list_leaves_out_the_system_profiles_only_the_journal_runs(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $scriptEditor = ProfileBase::scriptEditor()->key;

        $this->actingAs($journal->ownerUser())->get(route('accounts.profiles'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(ProfilesPageLayout::COMPONENT)
                ->where('layout.items', fn (Collection $records) => ! $records->pluck('key')->contains($scriptEditor))
                ->etc(),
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
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
