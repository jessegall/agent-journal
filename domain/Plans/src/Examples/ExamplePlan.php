<?php

declare(strict_types=1);

namespace Domain\Plans\Examples;

use App\Engine\Data\JournalDto;
use App\Http\Examples\ExampleId;
use Domain\Plans\Data\PhaseViewData;
use Domain\Plans\Data\PlanPhasesData;
use Domain\Plans\Data\PlanProgressData;
use Domain\Plans\Enums\PlanStatus;
use Domain\Tasks\Enums\TaskStatus;

/**
 * A made-up plan of the example of the plans page.
 */
final class ExamplePlan extends JournalDto
{
    /**
     * @param  string  $key  of its texts and its address
     * @param  int  $number
     * @param  PlanStatus  $status
     * @param  list<ExamplePhase>  $phases
     */
    public function __construct(
        public readonly string $key,
        public readonly int $number,
        public readonly PlanStatus $status,
        public readonly array $phases = [],
    ) {}

    /**
     * Its id, which no plan of the journal can have.
     */
    public function id(): string
    {
        return ExampleId::of($this->key);
    }

    /**
     * Its title.
     */
    public function title(): string
    {
        return __("plans.example.{$this->key}.title");
    }

    /**
     * What it is for.
     */
    public function brief(): string
    {
        return __("plans.example.{$this->key}.brief");
    }

    /**
     * How far its tasks are.
     */
    public function progress(): PlanProgressData
    {
        return new PlanProgressData(
            $this->countOf(TaskStatus::Completed),
            $this->countOf(TaskStatus::Testing),
            array_sum(array_map(static fn (ExamplePhase $phase): int => count($phase->statuses), $this->phases)),
        );
    }

    /**
     * Its phases, the first one not finished marked once the plan is approved.
     */
    public function toPhases(): PlanPhasesData
    {
        $started = $this->status->needsApproval() ? [] : $this->phases;

        $current = array_find(
            $started,
            static fn (ExamplePhase $phase): bool => ! $phase->isFinished(),
        );

        return PlanPhasesData::from([
            'title' => __('plans.phases.title'),
            'showTasksLabel' => __('plans.phases.show_tasks'),
            'phases' => array_map(
                static fn (ExamplePhase $phase): PhaseViewData => $phase->toView($phase === $current),
                $this->phases,
            ),
        ]);
    }

    /**
     * How many of its tasks are in the status.
     */
    private function countOf(TaskStatus $status): int
    {
        return array_sum(array_map(static fn (ExamplePhase $phase): int => $phase->countOf($status), $this->phases));
    }
}
