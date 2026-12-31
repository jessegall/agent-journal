<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests\Stories;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Recordings\Data\RecordedMessageData;
use Domain\Core\Agents\Events\AgentNoticeWithdrawn;
use Domain\Plans\Events\PlanCompleted;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Listeners\CreateNoteOfPlan;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Tests\Support\NoteAssertableJournal;
use Override;
use PHPUnit\Framework\AssertionFailedError;
use Tests\Support\Attributes\Story;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\RecordedRun;

/**
 * A run of the example extension, in the form journal:record-events writes, is played again.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
#[Story('a recorded day: a question, and the note of a plan whose last task is done')]
final class RecordedDayOfNotesTest extends EngineTestCase
{
    use SeedsPlans;
    use StartsPlans;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_the_recorded_day_goes_the_same_way_again(): void
    {
        $line = __('test_extension.note_of_plan', [
            'plan' => 'Ship it',
            'done' => 1,
            'total' => 1,
            'tasks' => 'Build the boat',
        ]);

        $this->journal->replayed($this->recordedDay(), function (NoteAssertableJournal $journal) use ($line): void {
            $journal->assertNotesRead(['Where do the boxes go?', $line])->assertRaised(PlanCompleted::class, times: 1);
        });
    }

    public function test_a_listener_that_no_longer_acts_is_found_with_the_chain_that_ends_early(): void
    {
        $this->app->bind(CreateNoteOfPlan::class, fn () => $this->createQuietListener());

        $failure = $this->failureOf($this->recordedDay());

        $this->assertStringContainsString('not raised now: UpdateTaskCommand', $failure);
        $this->assertStringContainsString('CreateTestNoteCommand', $failure);
        $this->assertStringContainsString('NoteCreated', $failure);
        $this->assertStringNotContainsString('raised only now', $failure);
    }

    public function test_it_compares_only_what_the_extension_did_when_asked_and_still_finds_what_that_lost(): void
    {
        $own = ['Domain\\TestExtension\\'];

        $this->journal->replayed($this->dayWithoutNotice(), compared: $own);

        $this->assertStringContainsString('AgentNoticeWithdrawn', $this->failureOf($this->dayWithoutNotice()));

        $this->app->bind(CreateNoteOfPlan::class, fn () => $this->createQuietListener());

        $lost = $this->failureOf($this->recordedDay(), $own);

        $this->assertStringContainsString('not raised now: CreateTestNoteCommand', $lost);
        $this->assertStringNotContainsString('PlanCompleted', $lost);
    }

    public function test_a_beginning_that_no_class_in_the_recording_has_fails(): void
    {
        $failure = $this->failureOf($this->recordedDay(), ['Domain\\TestExtension\\', 'Domain\\TestExtention\\']);

        $this->assertStringContainsString('Domain\\TestExtention\\', $failure);
    }

    /**
     * The recorded run as if the journal had cancelled no notice then, which it does now.
     */
    private function dayWithoutNotice(): RecordedRun
    {
        $run = $this->recordedDay();
        $isKept = static fn (RecordedMessageData $line): bool => $line->class !== AgentNoticeWithdrawn::class;

        return RecordedRun::ofLines(array_values(array_filter($run->lines, $isKept)))->with($run->ids);
    }

    /**
     * What the replay of the run fails with.
     *
     * @param  RecordedRun  $run
     * @param  list<string>  $compared
     */
    private function failureOf(RecordedRun $run, array $compared = []): string
    {
        try {
            $this->journal->replayed($run, compared: $compared);
        } catch (AssertionFailedError $failure) {
            return $failure->getMessage();
        }

        $this->fail('The replay did not fail.');
    }

    /**
     * A listener in the place of the one that writes the note of a plan, which does nothing.
     */
    private function createQuietListener(): object
    {
        return new class
        {
            public function handle(PlanCompleted $completed): void {}
        };
    }

    /**
     * The recorded run, whose user and whose task from before the recording are those of the test.
     */
    private function recordedDay(): RecordedRun
    {
        [$actor, $taskId] = $this->startedPlan();

        $run = RecordedRun::fromFile(__DIR__.'/recorded-day-of-notes.jsonl');
        $done = array_last($run->steps());

        return $run->with([
            $run->actorIds()[0] => $actor->actorId(),
            $done->values['taskId'] => $taskId,
        ]);
    }

    /**
     * A user with a started plan of one task.
     *
     * @return array{Actor, string}
     */
    private function startedPlan(): array
    {
        $actor = $this->actor();
        $plan = $this->plan();
        $task = $this->taskIn($this->phaseOf($plan), 'Build the boat');

        $this->startPlan($plan->id);

        return [$actor, $task->id];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
