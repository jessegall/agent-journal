<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ReaderPage\ReaderPage;
use App\Support\Assign\Data\AssignmentData;
use App\Support\MarkdownText;
use Domain\Tasks\Data\TaskActionsData;
use Domain\Tasks\Data\TaskDependenciesData;
use Domain\Tasks\Data\TaskRunnerData;
use Domain\Tasks\Dtos\TaskDetail;
use Domain\Tasks\Dtos\TaskExecution;
use Domain\Tasks\Dtos\TaskText;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The task a task's page is about: its number, title, state and revision, its plan, its holder, latest run and who
 * runs it now, its brief, its waits both ways, why it ended or is blocked, and its tabs.
 */
#[TypeScript]
final class TaskPageTargetData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     * @param  string  $briefHtml  The brief as safe HTML: its Markdown drawn, nothing in it run.
     */
    public function __construct(
        public readonly ReaderPage $page,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
        public readonly TaskDependenciesData $waits,
        public readonly string $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly int $revision,
        public readonly string $brief,
        public readonly string $briefHtml,
        public readonly TaskActionsData $actions,
        public readonly string $label,
        public readonly string|Optional $planLabel = new Optional(),
        public readonly AssignmentData|Optional $holder = new Optional(),
        public readonly int|Optional $latestRun = new Optional(),
        public readonly TaskRunnerData|Optional $runningNow = new Optional(),
        public readonly string|Optional $focusedBy = new Optional(),
        public readonly string|Optional $blockReason = new Optional(),
        public readonly string|Optional $resultNote = new Optional(),
        public readonly string|Optional $cancelReason = new Optional(),
    ) {}

    /**
     * The task read with its texts, the label of the plan it belongs to, its waits and its tabs.
     *
     * @param  list<ChildPageTabData>  $tabs
     */
    public static function fromDetails(
        TaskDetail $details,
        TaskActionsData $actions,
        string|null $planLabel,
        TaskDependenciesData $waits,
        array $tabs,
    ): self {
        $execution = $details->execution;

        $payloads = array_filter([
            'page' => ReaderPage::forRecord($details->title),
            'tabs' => $tabs,
            'waits' => $waits,
            'number' => (string) $details->number,
            'title' => $details->title,
            'status' => $details->status,
            'revision' => $details->revision,
            'brief' => $details->text instanceof TaskText ? $details->text->brief : '',
            'briefHtml' => self::briefHtml($details),
            'actions' => $actions,
            'label' => "task {$details->number}",
            'planLabel' => $planLabel,
            'holder' => $details->holder->map(AssignmentData::ofHolder(...))->getOrElse(null),
            'latestRun' => $execution?->run->runNumber,
            'runningNow' => self::runningNow($execution),
            'focusedBy' => $execution?->focusedBy->getOrElse(null),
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

    private static function briefHtml(TaskDetail $details): string
    {
        if (! self::hasTaskText($details)) {
            return '';
        }

        return MarkdownText::safeHtmlOf($details->text->brief);
    }

    private static function runningNow(TaskExecution|null $execution = null): TaskRunnerData|null
    {
        if (self::hasNoRunningExecution($execution)) {
            return null;
        }

        return TaskRunnerData::from($execution->run);
    }

    /** @phpstan-assert-if-true TaskText $details->text */
    private static function hasTaskText(TaskDetail $details): bool
    {
        return $details->text instanceof TaskText;
    }

    /** @phpstan-assert-if-false !=null $execution */
    private static function hasNoRunningExecution(TaskExecution|null $execution = null): bool
    {
        return $execution === null || ! $execution->isRunningNow;
    }
}
