<?php

declare(strict_types=1);

namespace Domain\Tasks\Http\Pages\Tasks\Data;

use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\ReaderPage\ReaderPage;
use App\Support\Assign\Data\AssignmentData;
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
 * The header of a task's page: its number, title, state and revision, its plan, its holder, latest run and who runs it
 * now, why it ended or is blocked, and its tabs.
 *
 * @deprecated
 */
#[TypeScript]
final class TaskHeaderData extends Data
{
    /**
     * @param  list<ChildPageTabData>  $tabs
     */
    public function __construct(
        public readonly ReaderPage $page,
        #[DataCollectionOf(ChildPageTabData::class)]
        public readonly array $tabs,
        public readonly string $number,
        public readonly string $title,
        public readonly TaskStatus $status,
        public readonly int $revision,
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
     * The task read with its texts, the label of the plan it belongs to and its tabs.
     *
     * @param  list<ChildPageTabData>  $tabs
     */
    public static function fromDetails(TaskDetail $details, string|null $planLabel, array $tabs): self
    {
        $execution = $details->execution;

        $payloads = array_filter([
            'page' => ReaderPage::forRecord($details->title),
            'tabs' => $tabs,
            'number' => (string) $details->number,
            'title' => $details->title,
            'status' => $details->status,
            'revision' => $details->revision,
            'label' => "task {$details->number}",
            'planLabel' => $planLabel,
            'holder' => $details->holder->map(AssignmentData::ofHolder(...))->getOrElse(null),
            'latestRun' => $execution?->run->runNumber,
            'runningNow' => self::runningNow($execution),
            'focusedBy' => $execution?->focusedBy->getOrElse(null),
            'blockReason' => self::textWhen($details, TaskStatus::Blocked)?->blockReason,
            'resultNote' => self::textWhen($details, TaskStatus::Finished)?->resultNote,
            'cancelReason' => self::textWhen($details, TaskStatus::Cancelled)?->cancelReason,
        ], fn (mixed $headerValue) => $headerValue !== null);

        return self::from($payloads);
    }

    /**
     * The task's texts while it is in the state whose reason or note they carry; none in any other state.
     */
    private static function textWhen(TaskDetail $details, TaskStatus $status): TaskText|null
    {
        if ($details->status !== $status || ! $details->text instanceof TaskText) {
            return null;
        }

        return $details->text;
    }

    private static function runningNow(TaskExecution|null $execution = null): TaskRunnerData|null
    {
        if (self::hasNoRunningExecution($execution)) {
            return null;
        }

        return TaskRunnerData::from($execution->run);
    }

    /** @phpstan-assert-if-false !=null $execution */
    private static function hasNoRunningExecution(TaskExecution|null $execution = null): bool
    {
        return $execution === null || ! $execution->isRunningNow;
    }
}
