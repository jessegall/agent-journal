<?php

declare(strict_types=1);

namespace Domain\Plans\Examples;

use App\Engine\Data\JournalDto;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Data\ReaderLineData;
use App\Http\Examples\ExampleId;
use Domain\Plans\Data\PhaseViewData;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Http\Dialogs\AddPhaseTaskDialog;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A made-up phase of the example of the plans page, with the status of each of its tasks.
 */
final class ExamplePhase extends JournalDto
{
    /**
     * @param  string  $planKey
     * @param  int  $position
     * @param  int  $firstNumber  of its first task
     * @param  list<TaskStatus>  $statuses
     */
    public function __construct(
        public readonly string $planKey,
        public readonly int $position,
        public readonly int $firstNumber,
        public readonly array $statuses,
    ) {}

    /**
     * How many of its tasks are in the status.
     */
    public function countOf(TaskStatus $status): int
    {
        return count(array_filter($this->statuses, $status->is(...)));
    }

    /**
     * Whether every one of its tasks has ended.
     */
    public function isFinished(): bool
    {
        return array_all($this->statuses, static fn (TaskStatus $status): bool => $status->isEnded());
    }

    /**
     * The phase as the page of its plan shows it.
     */
    public function toView(bool $isCurrent): PhaseViewData
    {
        $progress = new PlanProgressData(
            $this->countOf(TaskStatus::Completed),
            $this->countOf(TaskStatus::Testing),
            count($this->statuses),
        );

        $label = $isCurrent ? 'plans.phase.label_now' : 'plans.phase.label';

        $dialog = DialogReferenceData::forRecord(
            AddPhaseTaskDialog::class,
            ExampleId::of("{$this->planKey}-{$this->position}"),
        );

        return PhaseViewData::builder()
            ->label(__($label, ['position' => $this->position]))
            ->title($this->text('title'))
            ->goal($this->text('goal'))
            ->progress($progress)
            ->progressLine($progress->line)
            ->isCurrent($isCurrent)
            ->isFinished($this->isFinished())
            ->tasks(array_map($this->taskLineAt(...), array_keys($this->statuses)))
            ->addTask(PageActionData::dialog(__('plans.phase.add_task'), $dialog))
            ->build();
    }

    /**
     * The task at the place, with its number and title, and its state at the end.
     */
    private function taskLineAt(int $place): ReaderLineData
    {
        $name = $place + 1;

        $text = __('plans.phase.task_line', [
            'number' => $this->firstNumber + $place,
            'title' => $this->text("task_{$name}"),
        ]);

        return ReaderLineData::withNote($text, $this->statuses[$place]->label());
    }

    /**
     * One of its texts.
     */
    private function text(string $name): string
    {
        return __("plans.example.{$this->planKey}.phase_{$this->position}.{$name}");
    }
}
