<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Enums\Icon;
use App\Http\Data\RecordReaderData;
use Domain\Plans\Models\Plan;

/**
 * A plan as the reader beside its list shows it, built from the model.
 */
final class PlanReaderData extends RecordReaderData
{
    /**
     * The plan with its number, state with its progress beside it and brief; its page adds the phases.
     */
    public static function fromPlan(Plan $plan): RecordReaderData
    {
        $plan->loadCount($plan->taskProgressCounts());

        return self::titled($plan->title)
            ->withIcon(Icon::Flag)
            ->withMeta(__('plans.from_plan.with_meta', ['number' => $plan->number]))
            ->withState($plan->status->label(), $plan->status->tone())
            ->withFact($plan->progressLine())
            ->withBody($plan->brief);
    }
}
