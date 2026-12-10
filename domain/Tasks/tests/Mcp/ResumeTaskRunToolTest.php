<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use Domain\Tasks\Commands\ResumeTaskRun\ResumeTaskRunCommand;
use Domain\Tasks\Mcp\Tools\ResumeTaskRunTool;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

#[TestsMcpTool(ResumeTaskRunTool::class)]
final class ResumeTaskRunToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $start = $journal->owner()->signedStart('Builder');
        $tasks = $journal->fixtures(TaskFixtureBuilder::class)->task('Release')->startRun('Release', 'Builder');
        $run = $tasks->runOf('Release', 1);

        return ToolCall::by($start)
            ->arguments(['run_id' => $run->id, 'request_key' => 'tool-1'])
            ->reply(ResumeTaskRunCommand::class, 1)
            ->expects(ResumeTaskRunCommand::class, ['runId' => $run->id]);
    }
}
