<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Http\Pages\Sequences\Runs\SequenceRunsPage;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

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
                ->has('layout.items')
                ->where('layout.views.1.isCurrent', true)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(SequencesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        return RouteCall::as(Caller::User);
    }
}
