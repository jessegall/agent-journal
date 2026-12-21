<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Data\ListItemGroupData;
use App\Http\Data\PanelItemData;
use App\Http\Menus\RecordMenu;
use Domain\Plans\Enums\PlanStatus;
use Domain\Plans\Models\Plan;

/**
 * A plan as an item of the Plans tab beside a chat, built from the model.
 */
final class PlanPanelItemData extends PanelItemData
{
    /**
     * The statuses in the order their groups stand; a cancelled plan stands among the completed ones.
     */
    private const array GROUP_ORDER = [PlanStatus::Started, PlanStatus::Draft, PlanStatus::Completed];

    /**
     * The plan in the group of its status, with its number, and how far it is below its title until it has ended.
     */
    public static function fromPlan(Plan $plan): PanelItemData
    {
        $item = self::atRoute($plan->id, $plan->title, Icon::Flag, 'plans.show')
            ->withIconStatus($plan->status->iconStatus(), $plan->status->label())
            ->withContextMenu(RecordMenu::referenceTo(RecordReference::of($plan)))
            ->inGroup(self::groupOf($plan->status))
            ->withNote(self::noteOf($plan));

        if ($plan->status->isEnded()) {
            return $item;
        }

        return $item->withLine("{$plan->progressLine()} · {$plan->updated_at?->ago()}");
    }

    /**
     * The group a plan of the status stands in.
     */
    private static function groupOf(PlanStatus $status): ListItemGroupData
    {
        $group = $status->isEnded() ? PlanStatus::Completed : $status;

        return ListItemGroupData::ofStatus($group, $group->label(), self::GROUP_ORDER, $status->isEnded());
    }

    /**
     * The number of the plan, after its status when it was cancelled.
     */
    private static function noteOf(Plan $plan): string
    {
        if ($plan->status->is(PlanStatus::Cancelled)) {
            return "{$plan->status->label()} · {$plan->number}";
        }

        return (string) $plan->number;
    }
}
