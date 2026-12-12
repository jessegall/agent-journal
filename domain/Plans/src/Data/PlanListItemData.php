<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\ListPageItemData;
use App\Http\Enums\Icon;
use Domain\Plans\Models\Plan;

/**
 * A plan as an item of its list, built from the model.
 */
final class PlanListItemData extends ListPageItemData
{
    /**
     * A plan as an item of the plans list, with its number, title and status.
     */
    public static function fromPlan(Plan $plan): ListPageItemData
    {
        $label = "Plan {$plan->number} · {$plan->title}";
        $href = route('plans.show', $plan->id);
        $progress = $plan->progressLine();

        return self::of($plan->id, $label, Icon::Flag, $href)->withLine($progress);
    }
}
