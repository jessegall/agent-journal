<?php

declare(strict_types=1);

namespace Domain\Tasks\Tests\Mcp;

use App\Actors\ActorReference;
use App\Assignments\AssignmentOutcome;
use App\Assignments\Commands\Assign\AssignCommand;
use App\Assignments\Enums\AssignmentOutcomeType;
use App\Mcp\Tools\AssignRecordTool;
use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Domain\Tasks\TasksDomain;
use Domain\Tasks\Tests\Fixtures\TaskFixtureBuilder;
use Tests\Deprecated\Support\DomainBoot;
use Tests\Deprecated\Support\Entries\Attributes\TestsMcpTool;
use Tests\Deprecated\Support\Entries\McpToolEntryTestCase;
use Tests\Deprecated\Support\Entries\ToolCall;
use Tests\Deprecated\Support\Seeding\TestJournal;

/**
 * An unheld task is given to an agent: the tool sends the one assign command and presents its outcome.
 */
#[TestsMcpTool(AssignRecordTool::class)]
final class AssignRecordToolTest extends McpToolEntryTestCase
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
        $builder = $journal->signedStart('Builder');
        $record = new RecordIdentity('tasks.task', $task->id);

        return ToolCall::by($start)
            ->forModel($task)
            ->arguments(['recipient' => ['type' => 'agent', 'id' => $builder->agent->id], 'request_key' => 'assign-1'])
            ->reply(AssignCommand::class, new AssignmentResult(
                [new AssignmentOutcome($record, null, AssignmentOutcomeType::Changed)],
                [],
            ))
            ->expects(AssignCommand::class, [
                'selection' => $record,
                'recipient' => AssigneeIdentity::ofActorReference(ActorReference::of($builder->agent)),
            ]);
    }
}
