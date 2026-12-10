<?php

declare(strict_types=1);

namespace Domain\Tasks\Mcp\Tools;

use App\Mcp\Data\ToolResult;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use App\Shell\Enums\ReadView;
use App\Support\Reads\Data\ReadRequest;
use Domain\Tasks\Support\Mcp\TaskReadResult;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name(TaskReadResult::TOOL)]
#[Description('Read a task summary or its context with the brief, result note, and reasons.')]
final class TaskReadTool extends JournalReadTool
{
    public function __construct(private readonly TaskReadResult $tasks) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            TaskReadResult::ID_ARGUMENT => $this->recordIdArgument($schema),
            'view' => $this->caseArgument($schema, ReadView::class),
            'continuation' => $schema->string(),
            'passage' => $schema->string()->max(64),
        ];
    }

    public function readRequest(ToolArgumentSet $arguments): ReadRequest
    {
        return TaskReadResult::requestFor($arguments->ulid(TaskReadResult::ID_ARGUMENT));
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        return $this->tasks->read($arguments->ulid(TaskReadResult::ID_ARGUMENT), $arguments);
    }
}
