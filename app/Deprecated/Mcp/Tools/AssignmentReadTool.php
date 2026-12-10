<?php

declare(strict_types=1);

namespace App\Deprecated\Mcp\Tools;

use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Mcp\Data\ToolResult;
use App\Deprecated\Mcp\Support\ToolArgumentSet;
use App\Deprecated\Records\Contracts\RecordRegistry;
use App\Deprecated\Support\Assign\AssignmentHolder;
use App\Deprecated\Support\Assign\Data\AssignmentData;
use App\Deprecated\Support\Data\RecordIdentity;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;
use App\Deprecated\Mcp\Tools\JournalReadTool;

/**
 * assignments_read: who holds one record, with the assignment reference a deliberate change must name.
 *
 * @deprecated
 */
#[IsReadOnly]
#[Name('assignments_read')]
#[Description('Who holds one record, such as tasks.task with its id, and the assignment reference a reassign or unassign must name; holder is null when nobody holds it.')]
final class AssignmentReadTool extends JournalReadTool
{
    public function __construct(
        private readonly AssigneeSource $assignees,
        private readonly RecordRegistry $records,
    ) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'record_type' => $schema->string()->max(100)->description('A registered record type such as tasks.task, plans.plan or plans.phase.')->required(),
            'record_id' => $this->recordIdArgument($schema),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $record = RecordIdentity::read($arguments->text('record_type'), $arguments->text('record_id'));
        $holders = $this->assignees->holdersOfRecords([$record]);
        $this->records->requireReadable($record);

        return ToolResult::succeeded([
            'record_type' => $record->type,
            'record_id' => $record->id,
            'holder' => $holders->forRecord($record)->map(
                fn (AssignmentHolder $holder) => AssignmentData::ofHolder($holder)->toArray(),
            )->getOrElse(null),
        ], []);
    }
}
