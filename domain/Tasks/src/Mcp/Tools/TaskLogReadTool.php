<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Support\Reads\Data\ReadRequest;
use Domain\Tasks\Support\Mcp\TaskLogReadResult;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name(TaskLogReadResult::TOOL)]
#[Description('Read one log line of a task, as search found it, with the lines around it.')]
final class TaskLogReadTool extends JournalReadTool
{
    public function __construct(private readonly TaskLogReadResult $lines) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            TaskReadResult::ID_ARGUMENT => $this->recordIdArgument($schema),
            TaskLogReadResult::ENTRY_ARGUMENT => $this->recordIdArgument($schema),
        ];
    }

    /**
     * A line is read under the read of its task: the same targeted tasks_read search asked before it showed it.
     */
    public function discoveryRequest(): ReadRequest
    {
        return ReadRequest::forDiscovery(TaskReadResult::TOOL);
    }

    public function readRequest(ToolArgumentSet $arguments): ReadRequest
    {
        return TaskReadResult::requestFor($arguments->ulid(TaskReadResult::ID_ARGUMENT));
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $taskId = $arguments->ulid(TaskReadResult::ID_ARGUMENT);
        $entryId = $arguments->ulid(TaskLogReadResult::ENTRY_ARGUMENT);

        return $this->lines->read(
            $taskId,
            $entryId,
        );
    }
}
