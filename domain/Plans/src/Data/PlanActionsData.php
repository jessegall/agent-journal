<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Http\PlanStatusAction;
use Domain\Plans\Models\Plan;

/**
 * A plan's actions in its list item's menu and on its reader, built from the model.
 */
final class PlanActionsData extends RecordActionsData
{
    /**
     * The steps the plan's status allows, showing its tasks, then deleting it.
     */
    public static function fromPlan(Plan $plan): RecordActionsData
    {
        $tasks = PageActionData::visit(__('plans.actions.show_tasks'), route('plans.tasks', $plan->id));

        return self::offered(PlanStatusAction::offeredFor($plan->status), $plan->id)
            ->withAction($tasks)
            ->withDelete(
                DeletePlanCommand::class,
                $plan->id,
                __('plans.actions.delete_question'),
                __('plans.actions.deleted'),
            );
    }
}
