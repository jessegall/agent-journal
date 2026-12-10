<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Http\Pages\Sequences\Runs\SequenceRunsPage;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * The owner opens the list of sequence runs.
 */
#[TestsRoute('GET', 'sequences.runs')]
final class SequenceRunsControllerRunsGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_runs_list_is_sent_with_no_run_read(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.runs'))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequenceRunsPage::COMPONENT)
                ->where('run', null)
                ->has('results.items')
                ->where('frame.views.1.isCurrent', true)
                ->etc());
    }

    public function test_paging_reloads_only_the_results_and_builds_no_follower_choices(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.runs'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('results', fn (AssertableInertia $reload) => $reload
                    ->has('results.items')
                    ->missing('frame')
                    ->missing('filters')
                    ->missing('selectedKey')
                    ->etc()),
        );
    }

    public function test_a_frame_reload_holds_the_frame_and_counts_no_results(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.runs'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->reloadOnly('frame', fn (AssertableInertia $reload) => $reload
                    ->has('frame.title')
                    ->missing('results')
                    ->missing('filters')
                    ->etc()),
        );
    }

    public function test_a_page_past_the_last_shows_the_last_page(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.runs', ['page' => 99]))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.pager.page', 1)
                ->where('results.pager.lastPage', 1)
                ->etc(),
        );
    }

    public function test_a_list_with_no_runs_has_one_empty_page_and_no_links(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $this->actingAs($journal->ownerUser())->get(route('sequences.runs'))->assertInertia(
            fn (AssertableInertia $page) => $page
                ->where('results.items', [])
                ->where('results.total', 0)
                ->where('results.pager.page', 1)
                ->where('results.pager.lastPage', 1)
                ->where('results.pager.first_page_url', null)
                ->where('results.pager.prev_page_url', null)
                ->where('results.pager.next_page_url', null)
                ->where('results.pager.last_page_url', null)
                ->etc(),
        );
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(SequencesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
