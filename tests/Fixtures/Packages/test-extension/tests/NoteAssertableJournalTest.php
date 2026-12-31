<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Events\TaskDeleted;
use Domain\Tasks\TasksDomain;
use Domain\TestExtension\Commands\CreateTestNote\CreateTestNoteCommand;
use Domain\TestExtension\Data\CreateNoteData;
use Domain\TestExtension\TestExtensionDomain;
use Domain\TestExtension\Tests\Support\NoteAssertableJournal;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;
use Tests\Support\Journal\AssertableJournal;
use Tests\Support\Journal\Passes;

/**
 * A story of an extension: notes come one after another, some of them by what the journal does.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
#[RequiresOptionalDomain(TasksDomain::class)]
#[TestSubject(NoteAssertableJournal::class)]
final class NoteAssertableJournalTest extends EngineTestCase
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

    public function test_a_day_of_notes_ends_with_the_note_of_the_finished_plan(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);
        $task = $this->taskIn($phase, 'Build the boat');

        $this->startPlan($plan->id);

        $done = new UpdateTaskCommand($task->id, UpdateTaskData::fromTaskStatus(TaskStatus::Completed));
        $line = __('test_extension.note_of_plan', [
            'plan' => $plan->title,
            'done' => 1,
            'total' => 1,
            'tasks' => 'Build the boat',
        ]);

        $this->journal
            ->always(function (AssertableJournal $journal): void {
                $journal->assertRaised(TaskDeleted::class, times: 0);
            })
            ->dispatched([
                'the day starts' => new CreateTestNoteCommand(CreateNoteData::new('Morning')),
                'it gets late' => Passes::minutes(5),
                'somebody writes' => new CreateTestNoteCommand(CreateNoteData::new('Evening')),
                'the work is done' => $done,
                'the day ends' => new CreateTestNoteCommand(CreateNoteData::new('Night')),
            ], function (NoteAssertableJournal $journal) use ($line): void {
                $journal->assertNotesRead(['Morning', 'Evening', $line, 'Night']);
            });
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
