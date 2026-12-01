<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use App\Http\Middleware\Web\SelectProject;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Domain\Sequences\SequencesDomain;
use Domain\Sequences\Values\SequenceStep;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsRoute;
use Tests\Support\Entries\Caller;
use Tests\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Support\Entries\RouteCall;
use Tests\Support\Seeding\TestJournal;
use Tests\Support\TestProjects;

/**
 * The owner defines a new sequence of steps.
 */
#[TestsRoute('POST', 'sequences.define-sequence')]
final class DefineSequencePostTest extends GuardedRouteEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(SequencesDomain::class);
    }

    public function test_a_step_s_empty_field_is_refused_under_its_step_by_the_name_the_form_shows(): void
    {
        $this->journal->owner();
        $expected = trans('validation.required', ['attribute' => new SaveSequenceRequest()->attributes()['steps.*.runs_when']]);
        $this->journal->recordCommands();

        $this->journal->route('POST', 'sequences.define-sequence', payload: [
            'name' => 'Release',
            'steps' => ['build' => ['id' => 'build', 'title' => 'Build', 'runs_when' => '', 'done_when' => 'green']],
        ], headers: [SelectProject::HEADER => TestProjects::local()->id])
            ->assertSessionHasErrors(['steps.build.runs_when' => $expected]);

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->headers([SelectProject::HEADER => TestProjects::local()->id])
            ->payload([
                'name' => 'Release',
                'steps' => [['id' => 'build', 'title' => 'Build', 'runs_when' => 'held', 'done_when' => 'green']],
            ])
            ->reply(DefineSequenceCommand::class, Str::ulid())
            ->expects(DefineSequenceCommand::class, [
                'name' => 'Release',
                'steps' => [new SequenceStep(id: 'build', title: 'Build', runsWhen: 'held', doneWhen: 'green')],
            ]);
    }
}
