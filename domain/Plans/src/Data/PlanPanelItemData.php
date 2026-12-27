<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;
use Illuminate\Support\Carbon;

/**
 * A plan as an item of the Plans tab beside a chat, built from the model.
 */
final class PlanPanelItemData extends PanelItemData
{
    /**
     * The plan in the group of its status, with its number, and how far it is below its title until it has ended.
     */
    public static function fromPlan(Plan $plan): PanelItemData
    {
        $item = self::atRoute($plan->id, $plan->title, Icon::Flag, 'plans.show')
            ->withIconStatus($plan->status->iconStatus(), $plan->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($plan)))
            ->inGroup($plan->status->group())
            ->endedWhen($plan->status->isEnded())
            ->withNumber($plan->number);

        if ($plan->status->is(PlanStatus::Cancelled)) {
            return $item->withNote($plan->status->label());
        }

        if ($plan->status->isEnded()) {
            return $item;
        }

        $changedAt = $plan->updated_at ?? Carbon::now();

        return $item->withLine("{$plan->progressLine()} · {$changedAt->ago()}")->sayingAgeOf($changedAt);
    }
}
