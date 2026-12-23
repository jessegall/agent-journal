<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use Domain\Plans\Models\Plan;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A plan as an item of its list, built from the model.
 */
#[TypeScript]
final class PlanListItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  PlanProgressData  $progress
     * @param  Option<string>  $href
     */
    public function __construct(
        string $key,
        string $label,
        Option $line,
        public readonly PlanProgressData $progress,
        Option $href,
    ) {
        parent::__construct(key: $key, label: $label, line: $line, icon: Icon::Flag, href: $href);
    }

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

        $item = self::from([
            'key' => $plan->id,
            'label' => $label,
            'line' => $plan->progressLine(),
            'progress' => $plan->taskProgress(),
            'href' => $href,
        ]);

        return $item->withIconStatus($plan->status->iconStatus(), $plan->status->label());
    }
}
