<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use Domain\Tasks\Commands\AbandonTaskWait\AbandonTaskWaitCommand;
use Domain\Tasks\Commands\StartTask\StartTaskCommand;
use Domain\Tasks\Exceptions\TaskWaitsUnmet;
use Domain\Tasks\Mcp\Tools\AbandonTaskWaitTool;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

#[TestsMcpTool(AbandonTaskWaitTool::class)]
final class AbandonTaskWaitToolTest extends McpToolEntryTestCase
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
            TaskWaitsUnmet::class,
            fn () => $journal->run(new StartTaskCommand($tasks->taskCalled('Ship')->id)),
        );
        $wait = $tasks->startWaitOf('Ship');

        return ToolCall::by($start)
            ->arguments(['wait_id' => $wait->id, 'request_key' => 'tool-1'])
            ->expects(AbandonTaskWaitCommand::class, ['waitId' => $wait->id]);
    }
}
