<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\RecordReaderData;
use Domain\Plans\Http\PlanStatusAction;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;

/**
 * A plan as the reader beside its list shows it, built from the model.
 */
final class PlanReaderData extends RecordReaderData
{
    private const string READER_PROGRESS = 'Progress';

    /**
     * The plan with its number, state, progress, brief, each phase with its tasks, and the actions its status offers.
     */
    public static function fromPlan(Plan $plan): RecordReaderData
    {
        $plan->loadCount($plan->taskProgressCounts());
        $phases = $plan->phases()->inOrder()->with('phaseTasks.task')->get()->all();

        $reader = self::titled($plan->title)
            ->withMeta("Plan {$plan->number}")
            ->withState($plan->status->label(), $plan->status->tone())
            ->withField(self::READER_PROGRESS, $plan->progressLine())
            ->withBody($plan->brief);

        $reader = array_reduce($phases, self::withPhase(...), $reader);
        $actions = PlanStatusAction::offeredFor($plan->status);

        return array_reduce(
            $actions,
            static fn (
                RecordReaderData $reader,
                PlanStatusAction $action,
            ): RecordReaderData => self::withAction($plan, $reader, $action),
            $reader,
        );
    }

    /**
     * The reader with one phase on it: its goal and its tasks.
     */
    private static function withPhase(RecordReaderData $reader, Phase $phase): RecordReaderData
    {
        return $reader->withSection($phase->heading(), $phase->readerLines());
    }

    /**
     * The reader with one action of the plan on it.
     */
    private static function withAction(Plan $plan, RecordReaderData $reader, PlanStatusAction $action): RecordReaderData
    {
        return $action->addTo($reader, $plan->id, $plan->number);
    }
}
