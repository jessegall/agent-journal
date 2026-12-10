<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Http\Pages\Sequences\SequencesPage;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Fixtures\Profiles\ProfileFixtureBoot;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner opens the list of sequences.
 */
#[TestsRoute('GET', 'sequences.index')]
final class SequencesControllerIndexGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_list_sends_the_sequences_and_reads_none(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green']),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('sequences.index'))->assertInertia(
            fn (AssertableInertia $page) => $page->component(SequencesPage::COMPONENT)
                ->where('results.items.0.key', $sequenceId)
                ->where('results.items.0.line', '1 step')
                ->where('selected', null)
                ->where('editor', null)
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
