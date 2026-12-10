<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Actors\ActorReference;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\Reassign\ReassignCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Mcp\Tools\ReassignRecordTool;
use App\Support\Assign\AssigneeIdentity;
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
 * A held task moves to another agent: the tool sends the one reassign command, naming the assignment it expects.
 */
#[TestsMcpTool(ReassignRecordTool::class)]
final class ReassignRecordToolTest extends McpToolEntryTestCase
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
        $first = $journal->signedStart('Builder');
        $second = $journal->signedStart('Reviewer');
        $record = new RecordIdentity('tasks.task', $task->id);

        return ToolCall::by($start)
            ->forModel($task)
            ->arguments([
                'expected_assignment' => [
                    'id' => (string) Str::ulid(),
                    'holder' => ['type' => 'agent', 'id' => $first->agent->id],
                ],
                'recipient' => ['type' => 'agent', 'id' => $second->agent->id],
                'request_key' => 'reassign-1',
            ])
            ->reply(ReassignCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(ReassignCommand::class, [
                'selection' => $record,
                'recipient' => AssigneeIdentity::ofActorReference(ActorReference::of($second->agent)),
            ]);
    }
}
