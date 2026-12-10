<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Mcp\Tools\StartTaskTool;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent takes an open task in hand and is given its run number.
 */
#[TestsMcpTool(StartTaskTool::class)]
final class StartTaskToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');

        return ToolCall::by($start)
            ->arguments(['task_id' => $task->id, 'request_key' => 'tasks-1'])
            ->reply(StartTaskCommand::class, 1)
            ->expects(StartTaskCommand::class, ['taskId' => $task->id]);
    }
}
