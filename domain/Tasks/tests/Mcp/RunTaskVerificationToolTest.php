<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use Domain\Tasks\Commands\RunTaskVerification\RunTaskVerificationCommand;
use Domain\Tasks\Mcp\Tools\RunTaskVerificationTool;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An agent records a check of its task run against a process run it started, and is given the check.
 */
#[TestsMcpTool(RunTaskVerificationTool::class)]
final class RunTaskVerificationToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $tasks = $journal->fixtures(TaskFixtureBuilder::class)->task('Ship the dock')->startRun('Ship the dock', 'Builder');
        $task = $tasks->taskCalled('Ship the dock');
        $verification = $journal->actAs('Builder')->createProcessRun('Check', 'cat composer.json');

        return ToolCall::by($start)
            ->arguments([
                'task_id' => $task->id,
                'run_number' => 1,
                'process_run_id' => $verification->id,
                'operation' => 'Run the tests.',
                'request_key' => 'tasks-1',
            ])
            ->reply(RunTaskVerificationCommand::class, Str::ulid())
            ->expects(RunTaskVerificationCommand::class, [
                'taskId' => $task->id,
                'runNumber' => 1,
                'processRunId' => $verification->id,
            ]);
    }
}
