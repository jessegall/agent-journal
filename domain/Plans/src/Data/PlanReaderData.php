<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\RecordReaderData;
use Domain\Plans\Models\Phase;
use Domain\Plans\Models\Plan;

/**
 * A plan as the reader beside its list shows it, built from the model.
 */
final class PlanReaderData extends RecordReaderData
{
    private const string READER_PROGRESS = 'Progress';

    /**
     * The plan with its number, state, progress, brief, and each phase with its tasks.
     */
    public static function fromPlan(Plan $plan): RecordReaderData
    {
        $plan->loadCount($plan->taskProgressCounts());

        $phases = $plan->phases()->inOrder()->with('phaseTasks.task')->get()->all();

        $reader = self::titled($plan->title)
            ->withMeta(__('plans.from_plan.with_meta', ['number' => $plan->number]))
            ->withState($plan->status->label(), $plan->status->tone())
            ->withField(self::READER_PROGRESS, $plan->progressLine())
            ->withBody($plan->brief);

        return array_reduce($phases, self::withPhase(...), $reader);
    }

    /**
     * The reader with one phase on it: its goal and its tasks.
     */
    private static function withPhase(RecordReaderData $reader, Phase $phase): RecordReaderData
    {
        return $reader->withSection($phase->heading(), $phase->readerLines());
    }
}
