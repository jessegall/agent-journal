<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use Domain\Tasks\Commands\AbandonTaskDependency\AbandonTaskDependencyCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskDependenciesUnmet;
use Domain\Tasks\Mcp\Tools\AbandonTaskDependencyTool;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(AbandonTaskDependencyTool::class)]
final class AbandonTaskDependencyToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $tasks = $journal->fixtures(TaskFixtureBuilder::class)->task('Design')->task('Ship')->waitFor('Ship', 'Design');
        $journal->actAs('Builder')->assertRefused(
            TaskDependenciesUnmet::class,
            fn () => $journal->run(new StartTaskCommand($tasks->taskCalled('Ship')->id)),
        );
        $wait = $tasks->startWaitOf('Ship');

        return ToolCall::by($start)
            ->arguments(['task_id' => $wait->task_id, 'wait_id' => $wait->id, 'request_key' => 'tool-1'])
            ->expects(AbandonTaskDependencyCommand::class, ['taskId' => $wait->task_id, 'waitId' => $wait->id]);
    }
}
