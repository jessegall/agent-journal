<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Dtos\SequenceStep;
use Domain\Sequences\Http\Controllers\SequencesController;
use Domain\Sequences\SequencesDomain;
use Inertia\Testing\AssertableInertia;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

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
            new SequenceStep(id: 'build', title: 'Build', runsWhen: 'held', doneWhen: 'green'),
        ], TestProjects::localOwner()->key()));

        $this->actingAs($journal->ownerUser())->get(route('sequences.edit', ['sequence' => $sequenceId]))
            ->assertInertia(fn (AssertableInertia $page) => $page->component(SequencesController::PAGE)
                ->where('editor.method', 'PATCH')
                ->where('editor.steps.0.title', 'Build')
                ->where('chosen', null)
                ->etc());
    }

    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner()->installProfiles();

        $sequenceId = $journal->run(new DefineSequenceCommand('Release', [
            new SequenceStep(id: 'build', title: 'Build', runsWhen: 'held', doneWhen: 'green'),
        ], TestProjects::localOwner()->key()));

        return RouteCall::as(Caller::User)
            ->parameters(['sequence' => $sequenceId]);
    }
}
