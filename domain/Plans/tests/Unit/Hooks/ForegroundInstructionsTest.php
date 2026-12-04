<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Unit\Hooks;

use App\States\StateBuilder;
use Domain\Plans\Models\Plan;
use Domain\Plans\PlansDomain;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Repositories\Support\TaskFinder;
use Domain\Tasks\Support\States\StartPayloads\TaskWorkStart;
use Domain\Tasks\Support\States\WorkOnTasksState;
use Domain\Tasks\TasksDomain;
use Tests\Support\DomainBoot;
use Tests\Support\TestText;
use Tests\TestCase;

/**
 * A task or plan frame names its work record and answers its own instruction, read fresh each time it is asked.
 */
final class ForegroundInstructionsTest extends TestCase
{
    /**
     * The domains this test uses beside core.
     */
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class, TasksDomain::class);
    }

    public function test_a_task_frame_names_its_task_and_run(): void
    {
        $state = new WorkOnTasksState(new TaskWorkStart(new Task()->forceFill([
            'id' => '01JD8X0G9M3QZ6V4K200000012',
            'number_group_id' => '01JD8X0G9M3QZ6V4K200000013',
            'number' => 12,
            'title' => 'Write the outline',
            'brief' => 'Write it.',
            'creator_type' => 'user',
            'creator_id' => '01JD8X0G9M3QZ6V4K200000014',
            'revision' => 1,
            'status' => TaskStatus::Started,
            'run_number' => 3,
            'project_id' => '01JD8X0G9M3QZ6V4K200000015',
        ])), app(StateBuilder::class), app(TaskFinder::class));

        $this->assertSame(Task::linkType(), $state->stateSubject()->type);
        $this->assertStringContainsString('12', TestText::words($state->instruction()));
        $this->assertStringContainsString('3', TestText::words($state->instruction()));
    }
}
