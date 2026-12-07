<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Http\Pages\Sequences\Runs\SequenceRunsPage;
use Domain\Sequences\SequencesDomain;
use Domain\Sequences\Tests\Fixtures\SequenceFixtureBuilder;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;

/**
 * The owner opens a run of a sequence.
 */
#[TestsRoute('GET', 'sequences.run')]
final class SequenceRunsControllerRunGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_run_requested_for_is_read_beside_its_actors_runs(): void
    {
        $journal = $this->journal->owner()->installProfiles()->agent('Ada');
        $runs = $journal->fixtures(SequenceFixtureBuilder::class)->run('Release', ['Build', 'Ship'])->startRun('Release', 'Ada');
        $run = $runs->runCalled('Release');
        $standing = "{$run->name} · step {$run->current_step} of 2 · Build";

        $this->actingAs($journal->ownerUser())->get(route('sequences.run', ['run' => $run->number]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequenceRunsPage::COMPONENT)
                ->where('run.number', $run->number)
                ->where('run.steps', ['Build', 'Ship'])
                ->where('layout.items.0.line', $standing)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(SequencesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $run = $journal->fixtures(SequenceFixtureBuilder::class)->createRun('Release', ['Build', 'Ship']);

        return RouteCall::as(Caller::User)
            ->parameters(['run' => $run->number]);
    }
}
