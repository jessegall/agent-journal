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
 * The owner opens the step editor of a sequence.
 */
#[TestsRoute('GET', 'sequences.edit')]
final class SequencesControllerEditGetTest extends GuardedRouteEntryTestCase
{
    public function test_the_steps_editor_of_the_sequence_is_sent(): void
    {
        $journal = $this->journal->owner()->installProfiles();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green']),
        ], TestProjectFactory::localOwner()->key()))->get()->id;

        $this->actingAs($journal->ownerUser())->get(route('sequences.edit', ['sequence' => $sequenceId]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequencesPage::COMPONENT)
                ->where('editor.method', 'PATCH')
                ->where('editor.steps.0.title', 'Build')
                ->where('selected', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return ProfileFixtureBoot::alongside(...DomainBoot::withRequirements(SequencesDomain::class));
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
