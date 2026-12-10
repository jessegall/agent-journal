<?php

declare(strict_types=1);

namespace Domain\Plans\Tests\Mcp;

use Domain\Plans\Commands\AddPhaseTasks\AddPhaseTasksCommand;
use Domain\Plans\Mcp\Tools\AddPhaseTasksTool;
use Domain\Plans\PlansDomain;
use Domain\Plans\Tests\Fixtures\PlanFixtureBuilder;
use Domain\Plans\Tests\Fixtures\TestPlan;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent places tasks in a phase at the revision it read.
 */
#[TestsMcpTool(AddPhaseTasksTool::class)]
final class AddPhaseTasksToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(PlansDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Planner');

        $phase = $journal->fixtures(
            PlanFixtureBuilder::class,
        )->plan('Release')->withPlan('Release', fn (TestPlan $plan) => $plan
            ->addPhase('Design'))->phaseCalled('Design');

        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return ToolCall::by($start)
            ->arguments([
                'phase_id' => $phase->id,
                'task_ids' => [$task->id],
                'expected_revision' => 1,
                'request_key' => 'plans-1',
            ])
            ->expects(AddPhaseTasksCommand::class, ['phaseId' => $phase->id, 'taskIds' => [$task->id]]);
    }
}
