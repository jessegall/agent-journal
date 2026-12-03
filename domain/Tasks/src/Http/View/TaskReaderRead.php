<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\View;

use App\Access\Contracts\CurrentAuthorizer;
use App\Actors\Contracts\ActorLabels;
use App\Agents\Enums\AccessType;
use App\Records\Contracts\RecordHolderLabel;
use App\Shell\Enums\ReadView;
use App\Support\Data\RecordIdentity;
use App\Support\NumberedPage;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Tasks\Contracts\TaskActivityRepository;
use Domain\Tasks\Contracts\TaskRepository;
use Domain\Tasks\Contracts\TaskWaitRepository;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskLogsData;
use Domain\Tasks\Data\TaskProofsData;
use Domain\Tasks\Data\TaskReaderData;
use Domain\Tasks\Data\TaskStreamEntryData;
use Domain\Tasks\Data\TaskStreamPageData;
use Domain\Tasks\Data\TaskWaitActionsData;
use Domain\Tasks\Data\TaskWaitChoiceData;
use Domain\Tasks\Data\TaskWaitsData;
use Domain\Tasks\Dtos\TaskCard;
use Domain\Tasks\Dtos\TaskFilters;
use Domain\Tasks\Enums\TaskStatus;
use Domain\Tasks\Http\Requests\TaskRequest;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskLogEntry;
use Domain\Tasks\Policies\TaskPolicy;
use Domain\Tasks\Policies\TaskRunPolicy;
use Domain\Tasks\Support\TaskStream;
use Spatie\LaravelData\Optional;

/**
 * One task read for its reader, on its own page or in the inspector: its texts, holder and run, the start, block and
 * cancel the caller may use, its comments, and its Waits, Logs and Proofs only when their tab is open.
 */
final readonly class TaskReaderRead
{
    public const int PROOFS_PER_PAGE = 30;

    private const int CHOICES = 10;

    public function __construct(
        private TaskRepository $tasks,
        private RecordHolderLabel $holders,
        private TaskStream $stream,
        private TaskActivityRepository $proofs,
        private CommentRepository $comments,
        private TaskWaitRepository $waits,
        private CurrentAuthorizer $authorizer,
        private ActorLabels $labels,
    ) {}

    public function read(string $taskId, TaskRequest $input): TaskReaderData
    {
        $details = $this->tasks->details($taskId, ReadView::Context);
        $actions = $this->actionsOf($taskId);
        $comments = $this->comments->list(new RecordIdentity(Task::linkType(), $taskId), $input->commentsPage());
        $planLabel = $this->holders->labelOf(new RecordIdentity(Task::linkType(), $taskId));
        $logs = $this->logsOf($input, $taskId);
        $proofs = $this->proofsOf($input, $taskId);
        $waits = $this->waitsOf($taskId);

        $waitActions = $this->waitActions($input, $taskId);

        return TaskReaderData::fromDetails(
            $details,
            $actions,
            $comments,
            $planLabel,
            $logs,
            $proofs,
            $waits,
            $waitActions,
        );
    }

    private function waitsOf(string $taskId): TaskWaitsData
    {
        $waits = $this->waits->waitsOf($taskId);

        return TaskWaitsData::ofWaits($waits, $this->labels->labelsFor($waits->skippers()));
    }

    private function logsOf(TaskRequest $input, string $taskId): TaskLogsData|Optional
    {
        if (! $input->isAskingForLogs()) {
            return Optional::create();
        }

        $before = $input->logsBefore();

        return TaskLogsData::from([
            'newest' => $this->stream->page($taskId, ''),
            'older' => $this->older($before, $taskId),
            ...$this->selectedLineOf($input, $taskId),
        ]);
    }

    /**
     * The log line a search opened the Logs tab at: shown first when the task still has it, else marked gone, never
     * replaced by another line.
     *
     * @return array<string, mixed>
     */
    private function selectedLineOf(TaskRequest $input, string $taskId): array
    {
        if (! $input->isAskingForEntry()) {
            return [];
        }

        $entry = TaskLogEntry::query()->ofTask($taskId)->whereKey($input->entryId())->first();

        if (! $entry instanceof TaskLogEntry) {
            return ['isSelectedGone' => true];
        }

        return ['selected' => TaskStreamEntryData::ofLine($entry->line)];
    }

    private function proofsOf(TaskRequest $input, string $taskId): TaskProofsData|Optional
    {
        if (! $input->isAskingForProofs()) {
            return Optional::create();
        }

        $after = $input->proofsAfter();
        $page = $this->proofs->proofsOf($taskId, $after === '' ? null : $after, self::PROOFS_PER_PAGE);

        $fields = [
            'after' => $after,
            'proofs' => $page->proofs,
        ];

        if ($page->nextAfter !== null) {
            $fields['nextAfter'] = $page->nextAfter;
        }

        return TaskProofsData::from($fields);
    }

    /**
     * What the caller may do with the task's waits: the task's own policy decides Edit (add, remove) and Admin
     * (skip); an ended task offers none, with the reason; a search lists at most ten other tasks.
     */
    private function waitActionsOf(TaskRequest $input, string $taskId): TaskWaitActionsData
    {
        $task = Task::findForId($taskId);

        $allowed = $this->authorizer->filterActions(TaskPolicy::class, $task, [AccessType::Edit, AccessType::Admin]);

        $hasEnded = $task->status->hasEnded();
        $search = $input->prerequisiteSearch();

        $choices = $this->choices($search, $hasEnded);

        $others = array_filter($choices, fn (TaskCard $card) => $card->id !== $taskId);
        $choiceData = array_map(fn (TaskCard $card) => TaskWaitChoiceData::ofCard($card), $others);

        return TaskWaitActionsData::from([
            'canEdit' => ! $hasEnded && in_array(AccessType::Edit, $allowed, true),
            'canSkip' => ! $hasEnded && in_array(AccessType::Admin, $allowed, true),
            'choices' => array_values($choiceData),
            'reason' => $hasEnded
                ? "Task {$task->number} has ended, so its waits no longer change."
                : Optional::create(),
        ]);
    }

    /**
     * What the caller may do with the task now: start it when the run policy lets them create a run, the task is open
     * or blocked and its waits are met; block its started run and cancel it while it has not ended when they hold the
     * run's edit; the reason when start is not offered.
     */
    private function actionsOf(string $taskId): TaskActionsData
    {
        $task = Task::findForId($taskId);

        $allowed = $this->authorizer->filterActions(
            TaskRunPolicy::class,
            $task,
            [AccessType::Create, AccessType::Edit],
        );

        $canCreate = in_array(AccessType::Create, $allowed, true);
        $canEditRun = in_array(AccessType::Edit, $allowed, true);
        $isWaiting = $this->waits->readyAmong([$task->id]) === [];

        $offersStart = ! $task->status->hasEnded() && $task->status !== TaskStatus::Started;

        $startReason = match (true) {
            $isWaiting => "Task {$task->number} waits for other tasks to finish.",
            ! $canCreate => 'You may not start this task.',
            default => null,
        };

        $payloads = array_filter([
            'offersStart' => $offersStart,
            'canStart' => $offersStart && $startReason === null,
            'canBlock' => $canEditRun && $task->status === TaskStatus::Started,
            'canCancel' => $canEditRun && ! $task->status->hasEnded(),
            'canFinish' => $canEditRun && $task->status === TaskStatus::Started,
            'runNumber' => $task->run_number,
            'startReason' => $startReason,
        ], fn (mixed $actionValue) => $actionValue !== null);

        return TaskActionsData::from($payloads);
    }

    private function waitActions(TaskRequest $input, string $taskId): TaskWaitActionsData|Optional
    {
        if (! $input->isAskingForWaits()) {
            return Optional::create();
        }

        return $this->waitActionsOf($input, $taskId);
    }

    private function older(string $before, string $taskId): TaskStreamPageData|Optional
    {
        if ($before === '') {
            return Optional::create();
        }

        return $this->stream->page($taskId, $before);
    }

    /**
     * @return list<TaskCard>
     */
    private function choices(string $search, bool $hasEnded): array
    {
        if ($search === '' || $hasEnded) {
            return [];
        }

        return $this->tasks->list(
            new TaskFilters(search: $search, page: new NumberedPage(1, self::CHOICES)),
        )->cards;
    }
}
