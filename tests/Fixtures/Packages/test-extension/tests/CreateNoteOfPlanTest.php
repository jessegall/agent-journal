<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use Domain\Plans\Tests\Support\SeedsPlans;
use Domain\Plans\Tests\Support\StartsPlans;
use Domain\Tasks\Commands\UpdateTask\UpdateTaskCommand;
use Domain\Tasks\Data\UpdateTaskData;
use Domain\Tasks\Enums\TaskStatus;
use Domain\TestExtension\Listeners\CreateNoteOfPlan;
use Domain\TestExtension\Models\Note;
use Domain\TestExtension\TestExtensionDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * An extension asks how far a plan of the journal is, and which tasks it has.
 */
#[TestSubject(CreateNoteOfPlan::class)]
final class CreateNoteOfPlanTest extends EngineTestCase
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

    public function test_a_completed_plan_leaves_a_note_with_its_tasks_in_their_order(): void
    {
        $plan = $this->plan();
        $phase = $this->phaseOf($plan);

        $taskIds = [$this->taskIn($phase, 'Build the boat')->id, $this->taskIn($phase, 'Paint it')->id];

        $this->startPlan($plan->id);

        foreach (array_reverse($taskIds) as $taskId) {
            $this->assertSame([], Note::query()->pluck('title')->all());

            $done = UpdateTaskData::fromTaskStatus(TaskStatus::Completed);

            $this->dispatch(new UpdateTaskCommand($taskId, $done));
        }

        $line = __('test_extension.note_of_plan', [
            'plan' => $plan->title,
            'done' => 2,
            'total' => 2,
            'tasks' => 'Build the boat, Paint it',
        ]);

        $this->assertSame([$line], Note::query()->pluck('title')->all());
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
