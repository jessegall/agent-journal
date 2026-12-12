<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\RecordActionsData;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Http\PlanStatusAction;
use Domain\Plans\Models\Plan;

/**
 * A plan's actions in its list item's menu and on its reader, built from the model.
 */
final class PlanActionsData extends RecordActionsData
{
    private const string DELETE_QUESTION = 'Delete this plan?';

    private const string DELETED = 'Plan deleted.';

    /**
     * The steps the plan's status allows, then deleting it.
     */
    public static function fromPlan(Plan $plan): RecordActionsData
    {
        return self::offered(PlanStatusAction::offeredFor($plan->status), $plan->id)
            ->withDelete(DeletePlanCommand::class, $plan->id, self::DELETE_QUESTION, self::DELETED);
    }
}
