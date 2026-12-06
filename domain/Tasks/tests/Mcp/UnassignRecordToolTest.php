<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\UnassignRecord\UnassignRecordCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Mcp\Tools\UnassignRecordTool;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Illuminate\Support\Str;
use Tests\Support\DomainBoot;
use Tests\Support\Entries\Attributes\TestsMcpTool;
use Tests\Support\Entries\McpToolEntryTestCase;
use Tests\Support\Entries\ToolCall;
use Tests\Support\Seeding\TestJournal;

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
            ->reply(UnassignRecordCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(UnassignRecordCommand::class, ['record' => $record]);
    }
}
