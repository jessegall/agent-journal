<?php

declare(strict_types=1);

namespace Domain\Tasks\Support\Mcp;

use App\Mcp\Contracts\ContinuationCodec as ContinuationCodecContract;
use App\Mcp\Contracts\TextFieldPager as TextFieldPagerContract;
use App\Mcp\Data\ToolResult;
use App\Mcp\Support\Continuation;
use App\Mcp\Support\ToolArguments;
use App\Shell\Enums\ReadView;
use App\Support\Assign\AssignmentHolder;
use App\Support\Assign\Data\AssignmentData;
use App\Support\Reads\Data\ReadRequest;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Data\TaskDetails;
use Domain\Tasks\Data\TaskExecutionData;
use Domain\Tasks\Data\TaskText;
use Domain\Tasks\Dtos\TaskBriefLocation;
use Domain\Tasks\Exceptions\TaskLocationUnavailable;

/**
 * Presents the same task details for the tool and resource.
 */
final readonly class TaskReadResult
{
    public const string TOOL = 'tasks_read';

    public const string ID_ARGUMENT = 'task_id';

    private const int INLINE_TEXT_BYTES = 3000;

    public function __construct(
        private TaskRepository $tasks,
        private ContinuationCodecContract $continuations,
        private TextFieldPagerContract $fields,
    ) {}

    /**
     * The read of one task by id, targeted at that task so a grant scoped to it admits it; the tool, the resource
     * and search all ask with this one request.
     */
    public static function requestFor(string $taskId): ReadRequest
    {
        return ReadRequest::forRecord(self::TOOL, self::ID_ARGUMENT, $taskId);
    }

    public function read(string $taskId, ToolArguments $arguments): ToolResult
    {
        $excerpt = $arguments->optionalText('passage');

        if ($excerpt !== null) {
            return $this->readAt($taskId, TaskBriefLocation::fromId($excerpt));
        }

        $cursor = $arguments->continuation();
        $view = $this->view($cursor, $arguments);
        $task = $this->tasks->details($taskId, $view);
        $summary = $this->summary($task);
        $text = $this->text($task);
        $encoded = json_encode($text, JSON_THROW_ON_ERROR);

        if ($cursor !== null) {
            $position = $this->continuations->open($cursor, self::TOOL, $taskId);
            $position->assertCurrentRevision($task->revision);

            return $this->fields->page($summary, $text, $position, 'task_id');
        }

        if (strlen($encoded) <= self::INLINE_TEXT_BYTES) {
            return ToolResult::succeeded([...$summary, ...$text]);
        }

        $read = new Continuation(self::TOOL, $taskId, [], 1, revision: $task->revision);
        $position = $this->fields->start($read, $text);

        return $this->fields->page($summary, $text, $position, 'task_id');
    }

    /**
     * The task's context opened at the brief excerpt a search found, so the first read shows it; a brief changed
     * since, or an excerpt it no longer has, is unavailable.
     *
     * @throws TaskLocationUnavailable
     */
    public function readAt(string $taskId, TaskBriefLocation $excerpt): ToolResult
    {
        $task = $this->tasks->details($taskId, ReadView::Context);
        $text = $this->text($task);

        if (! isset($text[TaskBriefLocation::FIELD])) {
            throw TaskLocationUnavailable::make();
        }

        [$line, $character] = $excerpt->startIn($text[TaskBriefLocation::FIELD], $task->revision);

        $read = new Continuation(self::TOOL, $taskId, [], 1, revision: $task->revision);
        $position = $this->fields->startAt($read, $text, TaskBriefLocation::FIELD, $line, $character);

        return $this->fields->page($this->summary($task), $text, $position, 'task_id');
    }

    /**
     * @return array<string, mixed>
     */
    private function summary(TaskDetails $task): array
    {
        return [
            'task_id' => $task->id,
            'number' => $task->number,
            'title' => $task->title,
            'state' => $task->status->value,
            'revision' => $task->revision,
            'holder' => $task->holder->map(
                fn (AssignmentHolder $holder) => AssignmentData::ofHolder($holder)->toArray(),
            )->getOrElse(null),
            'execution' => TaskExecutionData::fieldsOf($task->execution),
        ];
    }

    /**
     * @return array<string, string>
     */
    private function text(TaskDetails $task): array
    {
        if (! $task->text instanceof TaskText) {
            return [];
        }

        return array_filter([
            'brief' => $task->text->brief,
            'result_note' => $task->text->resultNote,
            'block_reason' => $task->text->blockReason,
            'cancel_reason' => $task->text->cancelReason,
        ], is_string(...));
    }

    private function view(string|null $cursor, ToolArguments $arguments): mixed
    {
        if ($cursor !== null) {
            return ReadView::Context;
        }

        return $arguments->enumOr('view', ReadView::Summary);
    }
}
