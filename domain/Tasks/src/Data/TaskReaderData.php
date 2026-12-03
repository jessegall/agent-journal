<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Support\Assign\Data\AssignmentData;
use App\Support\MarkdownText;
use Domain\Comments\Data\CommentList;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One task's reader: its number, title, state and revision, its plan, its holder, latest run and who runs it now, its
 * brief, the Logs, Proofs and waits it asked for, a block's reason, and its comments.
 */
#[TypeScript]
final class TaskReaderData extends Data
{
    public function __construct(
        public readonly string $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly int $revision,
        public readonly string $brief,
        // The brief as safe HTML: its Markdown drawn, nothing in it run.
        public readonly string $briefHtml,
        public readonly TaskActionsData $actions,
        public readonly string $label,
        public readonly CommentList $comments,
        public readonly string|Optional $planLabel = new Optional(),
        public readonly AssignmentData|Optional $holder = new Optional(),
        public readonly int|Optional $latestRun = new Optional(),
        public readonly TaskRunnerData|Optional $runningNow = new Optional(),
        public readonly string|Optional $focusedBy = new Optional(),
        public readonly TaskLogsData|Optional $logs = new Optional(),
        public readonly TaskProofsData|Optional $proofs = new Optional(),
        public readonly TaskWaitsData|Optional $waits = new Optional(),
        public readonly TaskWaitActionsData|Optional $waitActions = new Optional(),
        public readonly string|Optional $blockReason = new Optional(),
        public readonly string|Optional $resultNote = new Optional(),
        public readonly string|Optional $cancelReason = new Optional(),
    ) {}

    /**
     * The reader of a task read with its texts, the label of the plan it belongs to, and the tabs it was asked for.
     */
    public static function fromDetails(
        TaskDetails $details,
        TaskActionsData $actions,
        CommentList $comments,
        string|null $planLabel,
        TaskLogsData|Optional $logs,
        TaskProofsData|Optional $proofs,
        TaskWaitsData|Optional $waits,
        TaskWaitActionsData|Optional $waitActions,
    ): self {
        $execution = $details->execution;

        $payloads = array_filter([
            'number' => (string) $details->number,
            'title' => $details->title,
            'status' => $details->status,
            'revision' => $details->revision,
            'brief' => $details->text instanceof TaskText ? $details->text->brief : '',
            'briefHtml' => self::briefHtml($details),
            'actions' => $actions,
            'label' => "task {$details->number}",
            'comments' => $comments,
            'planLabel' => $planLabel,
            'holder' => $details->holder->map(AssignmentData::ofHolder(...))->getOrElse(null),
            'latestRun' => $execution?->runNumber,
            'runningNow' => self::runningNow($execution),
            'focusedBy' => $execution?->focusedBy->getOrElse(null),
            'logs' => $logs instanceof Optional ? null : $logs,
            'proofs' => $proofs instanceof Optional ? null : $proofs,
            'waits' => $waits instanceof Optional ? null : $waits,
            'waitActions' => $waitActions instanceof Optional ? null : $waitActions,
            'blockReason' => $details->status === TaskStatus::Blocked && $details->text instanceof TaskText
                ? $details->text->blockReason
                : null,
            'resultNote' => $details->status === TaskStatus::Finished && $details->text instanceof TaskText
                ? $details->text->resultNote
                : null,
            'cancelReason' => $details->status === TaskStatus::Cancelled && $details->text instanceof TaskText
                ? $details->text->cancelReason
                : null,
        ], fn (mixed $readerValue) => $readerValue !== null);

        return self::from($payloads);
    }

    private static function briefHtml(TaskDetails $details): string
    {
        if (! $details->text instanceof TaskText) {
            return '';
        }

        return MarkdownText::safeHtmlOf($details->text->brief);
    }

    private static function runningNow(TaskExecution|null $execution): TaskRunnerData|null
    {
        if ($execution === null || ! $execution->isRunningNow) {
            return null;
        }

        return TaskRunnerData::fromExecution($execution);
    }
}
