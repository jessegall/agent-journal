<?php

declare(strict_types=1);

namespace Domain\Plans\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\RecordReference;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Plans\Data\PlanCardData;
use Domain\Plans\Events\PlanEvent;
use Domain\Plans\Models\PhaseTask;
use Domain\Plans\Models\Plan;
use Domain\Plans\Support\PlanProgressReader;
use Domain\Tasks\Events\TaskRecordEvent;
use Domain\Tasks\Models\Task;
use Override;

/**
 * The card of a plan, with how many of its tasks are done, what goes on and what is next as they are now.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(PlanEvent::class, TaskRecordEvent::class)]
#[CardOf(Plan::class, PlanCardData::class, isOfferedForDock: true)]
final readonly class PlanCard extends RecordCard
{
    public function __construct(private PlanProgressReader $progress) {}

    /**
     * The plans and the tasks in them, whose progress the card counts.
     */
    #[Override]
    public function shownRecords(array $records): array
    {
        $plans = Plan::query()->whereKey(array_column($records, 'id'));
        $taskIds = PhaseTask::queryUnder($plans)->pluck('task_id')->map(strval(...))->values()->all();

        return [...$records, ...array_map(RecordReference::to(Task::class, ?), $taskIds)];
    }

    /**
     * The plans with these ids, with their phases and tasks read and the progress of their tasks counted at once.
     *
     * @param  list<string>  $recordIds
     * @return iterable<Plan>
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        $plans = Plan::query()->findMany($recordIds)->load('phases.phaseTasksInOrder');

        $this->progress->count($plans->values()->all());

        return $plans;
    }
}
