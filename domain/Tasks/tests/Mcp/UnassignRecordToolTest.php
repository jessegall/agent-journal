<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\Unassign\UnassignCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Mcp\Tools\UnassignRecordTool;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * A held task is given back: the tool sends the one unassign command, naming the assignment it expects.
 */
#[TestsMcpTool(UnassignRecordTool::class)]
final class UnassignRecordToolTest extends McpToolEntryTestCase
{
    protected static function bootedDomains(): array
    {
        return DomainBoot::withRequirements(TasksDomain::class);
    }

    protected function arrange(TestJournal $journal): ToolCall
    {
        $journal->owner();
        $task = $journal->fixtures(TaskFixtureBuilder::class)->createTask('Ship the dock');
        $start = $journal->signedStart('Planner');
        $holder = $journal->signedStart('Builder');
        $record = new RecordIdentity('tasks.task', $task->id);

        return ToolCall::by($start)
            ->forModel($task)
            ->arguments([
                'expected_assignment' => [
                    'id' => (string) Str::ulid(),
                    'holder' => ['type' => 'agent', 'id' => $holder->agent->id],
                ],
                'request_key' => 'unassign-1',
            ])
            ->reply(UnassignCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(UnassignCommand::class, ['selection' => $record]);
    }
}
