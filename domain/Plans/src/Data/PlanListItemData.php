<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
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
        $label = __('plans.list_item.from_plan.label', [
            'number' => $plan->number,
            'title' => $plan->title,
        ]);

        $href = route('plans.show', $plan->id);
        $progress = $plan->progressLine();

        $item = self::of($plan->id, $label, Icon::Flag, $href)->withLine($progress);

        return $item->withIconStatus($plan->status->iconStatus(), $plan->status->label());
    }
}
