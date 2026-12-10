<?php

declare(strict_types=1);

namespace Domain\Plans\Mcp\Tools;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Data\NextAction;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\McpReadContinuation;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\JournalReadTool;
use Domain\Plans\Contracts\PlanSource;
use Domain\Plans\Dtos\PhaseDetail;
use Domain\Plans\Resolvers\PhaseResolver;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

/**
 * @deprecated
 */
#[IsReadOnly]
#[Name('phases_read')]
#[Description('Read a phase and its ordered task references.')]
final class PhaseReadTool extends JournalReadTool
{
    public function __construct(private readonly ContinuationCodecContract $continuations) {}

    public function schema(JsonSchema $schema): array
    {
        return [
            'phase_id' => $this->recordIdArgument($schema),
            'continuation' => $schema->string(),
        ];
    }

    protected function read(ToolArgumentSet $arguments): ToolResult
    {
        $record = PhaseResolver::one($arguments->ulid('phase_id'))->resolve();
        $phase = $record->details($record->taskIds());
        $cursor = $arguments->continuation();
        $offset = $this->startOffset($cursor, $phase->id, $phase->revision);
        $next = $offset + PlanSource::TASKS_PER_READ;
        $position = new McpReadContinuation($this->name(), $phase->id, [], $next, revision: $phase->revision);

        $responseFields = [
            'phase_id' => $phase->id,
            'plan_id' => $phase->planId,
            'number' => $phase->number,
            'title' => $phase->title,
            'revision' => $phase->revision,
            'task_ids' => array_slice($phase->taskIds, $offset, PlanSource::TASKS_PER_READ),
        ];

        $nextActions = $this->nextActions($next, $phase, $position);

        return ToolResult::succeeded($responseFields, $nextActions);
    }

    /**
     * Where this read starts in the phase's tasks: the first one, or where the continuation stopped.
     */
    private function startOffset(string|null $cursor, string $phaseId, int $revision): int
    {
        if ($cursor === null) {
            return 0;
        }

        return $this->offset($cursor, $phaseId, $revision);
    }

    private function offset(string $cursor, string $phaseId, int $revision): int
    {
        $position = $this->continuations->open($cursor, $this->name(), $phaseId);
        $position->assertCurrentRevision($revision);

        return $position->offset;
    }

    /**
     * @return array{}|array{NextAction}
     */
    private function nextActions(int $next, PhaseDetail $phase, McpReadContinuation $position): array
    {
        if ($this->hasNoMoreTasks($next, $phase)) {
            return [];
        }

        return [$this->continuations->link($position, 'phase_id')];
    }

    private function hasNoMoreTasks(int $next, PhaseDetail $phase): bool
    {
        return $next >= count($phase->taskIds);
    }
}
