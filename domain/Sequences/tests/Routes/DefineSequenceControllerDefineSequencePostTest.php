<?php

declare(strict_types=1);

namespace Domain\Sequences\Tests\Routes;

use App\Deprecated\Http\Middleware\Web\SelectProject;
use Domain\Sequences\Commands\DefineSequence\DefineSequenceCommand;
use Domain\Sequences\Data\SequenceStepData;
use Domain\Sequences\Http\Requests\SaveSequenceRequest;
use Domain\Sequences\SequencesDomain;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsRoute;
use Tests\Deprecated\Support\Entries\Caller;
use Tests\Deprecated\Support\Entries\GuardedRouteEntryTestCase;
use Tests\Deprecated\Support\Entries\RouteCall;
use Tests\Deprecated\Support\Seeding\TestJournal;
use Tests\Deprecated\Support\TestProjectFactory;

/**
 * The owner defines a new sequence of steps.
 */
#[TestsRoute('POST', 'sequences.define-sequence')]
final class DefineSequenceControllerDefineSequencePostTest extends GuardedRouteEntryTestCase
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

        $this->journal->post('sequences.define-sequence', payload: [
            'name' => 'Release',
            'steps' => ['build' => ['id' => 'build', 'title' => 'Build', 'runs_when' => '', 'done_when' => 'green']],
        ], headers: [SelectProject::HEADER => TestProjectFactory::local()->id])
            ->assertSessionHasErrors(['steps.build.runs_when' => $expected]);

        $this->journal->assertNothingDispatched();
    }

    protected function arrange(TestJournal $journal): RouteCall
    {
        $journal->owner();

        return RouteCall::as(Caller::User)
            ->headers([SelectProject::HEADER => TestProjectFactory::local()->id])
            ->payload([
                'name' => 'Release',
                // The editor sends a new sequence's version as null.
                'version' => null,
                'steps' => [['id' => 'build', 'title' => 'Build', 'runs_when' => 'held', 'done_when' => 'green']],
            ])
            ->reply(DefineSequenceCommand::class, Str::ulid())
            ->expects(DefineSequenceCommand::class, [
                'name' => 'Release',
                'steps' => [SequenceStepData::from(['id' => 'build', 'title' => 'Build', 'runsWhen' => 'held', 'doneWhen' => 'green'])],
            ]);
    }
}
