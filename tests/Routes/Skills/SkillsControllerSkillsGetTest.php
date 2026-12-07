<?php

declare(strict_types=1);

namespace Tests\Routes\Skills;

use App\Http\Layouts\Skills\SkillsPageLayout;
use Domain\Profiles\Models\Profile;
use App\Skills\Shipped\JournalSkill;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens the Skills page: every skill, with none read beside the list.
 */
#[TestsRoute('GET', 'accounts.skills')]
final class SkillsControllerSkillsGetTest extends GuardedRouteEntryTestCase
{
    public function test_every_skill_is_listed_on_and_given_to_every_profile_with_none_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $profiles = Profile::query()->listed()->count();

        $this->actingAs($journal->ownerUser())->get(route('accounts.skills'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SkillsPageLayout::COMPONENT)
                ->where('layout.items.0.line', fn (string $line) => str_starts_with($line, "{$profiles} profiles · "))
                ->where('layout.filters.0.isCurrent', true)
                ->missing('target')
                ->etc(),
        );
    }

    public function test_the_off_filter_leaves_out_every_skill_that_is_on(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.skills', ['filter' => 'off']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.total', 0)->where('layout.filters.2.isCurrent', true)->etc(),
        );
    }

    public function test_a_search_keeps_only_the_skills_it_names(): void
    {
        $journal = $this->journal->owner()->installProfiles();
        $key = new JournalSkill()->key();

        $this->actingAs($journal->ownerUser())->get(route('accounts.skills', ['q' => $key]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('layout.items', fn (Collection $records) => $records->pluck('key')->contains($key))
                ->etc(),
        );
    }

    public function test_a_search_that_matches_no_skill_lists_none(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('accounts.skills', ['q' => 'zebra crossing']))->assertInertia(
            fn (AssertableInertia $page) => $page->where('layout.total', 0)->etc(),
        );
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->user('Member');

        return RouteCall::as(Caller::User)->hiddenFrom('Member');
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...parent::bootedDomains());
    }
}
