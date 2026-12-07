<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Http\Pages\Sequences\SequencesPage;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjectFactory;

/**
 * The owner opens a sequence's page.
 */
#[TestsRoute('GET', 'sequences.sequence')]
final class SequencesControllerSequenceGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_sequence_requested_for_is_read_with_its_steps(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green']),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('sequences.sequence', ['sequence' => $sequenceId]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequencesPage::COMPONENT)
                ->where('selected.id', $sequenceId)
                ->where('selected.steps.0.title', 'Build')
                ->where('editor', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return \Tests\Support\DomainBoot::withRequirements(\Domain\Profiles\ProfilesDomain::class, ...DomainBoot::withRequirements(SequencesDomain::class));
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green']),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        return RouteCall::as(Caller::User)
            ->parameters(['sequence' => $sequenceId]);
    }
}
