<?php

declare(strict_types=1);

namespace Tests\Engine;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Recordings\Data\RecordedMessageData;
use App\Engine\Shell\Contracts\ProcessLauncher;
use Domain\Tasks\Commands\CreateTask\CreateTaskCommand;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\CreateTaskData;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskCreated;
use Domain\Tasks\Events\TaskEnded;
use Domain\Tasks\Events\TaskUpdated;
use Domain\Tasks\Exceptions\TaskRefused;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\ActingAs;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\Journal\Passes;
use Tests\Support\Journal\QuietProcessLauncher;
use Tests\Support\Journal\RecordedRun;
use Tests\Support\Journal\Refused;
use Tests\Support\Journal\StepFailed;
use Tests\Support\Journal\TestedJournal;

#[TestSubject(TestedJournal::class)]
final class TestedJournalTest extends EngineTestCase
{
    public function test_a_stopped_made_up_turn_reaches_no_container(): void
    {
        $this->journal->dispatched([], static function (AssertableJournal $journal): void {});

        $this->assertInstanceOf(QuietProcessLauncher::class, $this->app->make(ProcessLauncher::class));
    }

    public function test_each_step_runs_in_order_and_its_events_are_asserted_together(): void
    {
        $this->actor();

        $this->journal->dispatched([
            'made' => $this->creation(),
            fn (array $earlier) => new UpdateTaskCommand($earlier['made']->id, $this->completed()),
        ], function (AssertableJournal $journal): void {
            $journal->assertRaisedInOrder(TaskCreated::class, TaskEnded::class)
                ->assertRaised(TaskUpdated::class, times: 1);
        });
    }

    public function test_a_rule_sees_what_one_step_raised_and_names_the_step_it_broke_after(): void
    {
        $this->actor();

        $this->journal->always(function (AssertableJournal $journal): void {
            $journal->assertRaised(TaskCreated::class, times: 1);
        });

        $failure = $this->failureOf(fn () => $this->journal->dispatched(
            [
                $this->creation(),
                'nothing' => Passes::minutes(5),
            ],
            static fn (AssertableJournal $journal) => $journal,
        ));

        $this->assertStringContainsString('After step 2 “nothing” (Passes)', $failure);
        $this->assertStringContainsString(basename(__FILE__), $failure);
    }

    public function test_a_step_that_fails_is_named_with_its_number_and_class(): void
    {
        $this->actor();

        $failure = $this->failureOf(fn () => $this->journal->dispatched(
            ['gone' => new UpdateTaskCommand('missing', $this->completed())],
            static fn (AssertableJournal $journal) => $journal,
        ));

        $this->assertStringContainsString('step 1 “gone” (UpdateTaskCommand) failed', $failure);
    }

    public function test_an_event_given_bare_reaches_the_rules_and_the_assertions(): void
    {
        $this->actor();

        $event = new TaskCreated('01abc', 1, []);

        $this->journal->dispatched([$event], function (AssertableJournal $journal): void {
            $journal->assertRaised(TaskCreated::class, static fn (TaskCreated $raised): bool => $raised->number === 1)
                ->assertNothingElseRaised();
        });
    }

    public function test_time_passes_and_a_step_may_be_taken_by_somebody_else(): void
    {
        $this->actor();

        $actor = $this->newActor();
        $before = Carbon::now();
        $actors = [];

        $this->journal->dispatched([
            Passes::days(2),
            new ActingAs($actor, function () use (&$actors): void {
                $actors[] = $this->app->make(CurrentActor::class)->actor()->actorId();
            }),
        ], static fn (AssertableJournal $journal) => $journal);

        $this->assertSame([$actor->actorId()], $actors);
        $this->assertGreaterThanOrEqual(2, (int) $before->diffInDays(Carbon::now()));
    }

    public function test_a_step_that_has_to_be_refused_fails_when_it_is_not(): void
    {
        $this->actor();

        $failure = $this->failureOf(fn () => $this->journal->dispatched(
            [new Refused($this->creation(), TaskRefused::class)],
            static fn (AssertableJournal $journal) => $journal,
        ));

        $this->assertStringContainsString('It was not refused', $failure);
    }

    public function test_a_closure_whose_parameter_is_no_journal_is_refused_in_words(): void
    {
        $this->actor();

        $this->assertThrows(
            fn () => $this->journal->dispatched([], static fn (string $journal) => $journal),
            \InvalidArgumentException::class,
            '$journal has to be typed as AssertableJournal',
        );
    }

    public function test_a_recorded_run_is_played_with_the_ids_and_the_time_of_the_test(): void
    {
        $recorded = $this->recordedDay();
        $actor = $this->actor();
        $before = Carbon::now();

        $run = RecordedRun::ofLines($recorded)->with([$recorded[0]->actorId->get() => $actor->actorId()]);

        $this->journal->replayed($run, function (AssertableJournal $journal): void {
            $journal->assertRaisedInOrder(TaskCreated::class, TaskEnded::class);
        });

        $this->assertGreaterThanOrEqual(300, $before->diffInSeconds(Carbon::now()));
    }

    public function test_a_recorded_run_that_goes_another_way_names_the_chain_that_differs(): void
    {
        $recorded = $this->recordedDay();
        $actor = $this->actor();
        $isNoEnd = static fn (RecordedMessageData $line): bool => $line->class !== TaskEnded::class;
        $shorter = array_values(array_filter($recorded, $isNoEnd));

        $run = RecordedRun::ofLines($shorter)->with([$recorded[0]->actorId->get() => $actor->actorId()]);

        $failure = $this->failureOf(fn () => $this->journal->replayed($run));

        $this->assertStringContainsString('raised only now: UpdateTaskCommand', $failure);
        $this->assertStringContainsString('TaskEnded', $failure);
        $this->assertStringNotContainsString('not raised now', $failure);
    }

    public function test_a_step_that_was_cut_off_may_lead_to_more_now(): void
    {
        $recorded = $this->recordedDay();
        $actor = $this->actor();
        $isNoEnd = static fn (RecordedMessageData $line): bool => $line->class !== TaskEnded::class;
        $shorter = array_values(array_filter($recorded, $isNoEnd));
        $steps = RecordedRun::ofLines($shorter)->steps();
        $last = array_last($steps);

        $end = RecordedMessageData::end(count($recorded) + 1, [$last->number => $last->class]);
        $run = RecordedRun::ofLines([...$shorter, $end]);

        $this->journal->replayed($run->with([$recorded[0]->actorId->get() => $actor->actorId()]));

        $this->assertSame([$last->number], $run->cutOff);
    }

    public function test_a_recorded_run_of_somebody_the_test_does_not_know_says_whom_to_name(): void
    {
        $recorded = $this->recordedDay();
        $run = RecordedRun::ofLines($recorded);

        $failure = $this->failureOf(fn () => $this->journal->replayed($run));

        $this->assertStringContainsString($run->actorIds()[0], $failure);
    }

    /**
     * A day of somebody who makes a task, tries to change one that is not there, and ends the first five minutes later.
     *
     * @return list<RecordedMessageData>
     */
    private function recordedDay(): array
    {
        $this->actor();

        $lines = $this->journal->recordChains();
        $task = $this->dispatch($this->creation());

        rescue(fn () => $this->dispatch(new UpdateTaskCommand('01abc', $this->completed())), report: false);

        $this->travel(5)->minutes();

        $this->dispatch(new UpdateTaskCommand($task->id, $this->completed()));

        return $lines->added;
    }

    private function creation(): CreateTaskCommand
    {
        return new CreateTaskCommand(CreateTaskData::new(title: 'Fix the socket'));
    }

    private function completed(): UpdateTaskData
    {
        return UpdateTaskData::fromTaskStatus(TaskStatus::Completed);
    }

    private function failureOf(\Closure $work): string
    {
        try {
            $work();
        } catch (StepFailed $failure) {
            return $failure->getMessage();
        } catch (AssertionFailedError $failure) {
            return $failure->getMessage();
        }

        $this->fail('Nothing failed.');
    }
}
