<?php

declare(strict_types=1);

namespace Domain\Plans\Data;

use App\Http\Data\PageActionData;
use App\Http\Data\RecordActionsData;
use Domain\Plans\Commands\DeletePlan\DeletePlanCommand;
use Domain\Plans\Models\Plan;

/**
 * A plan's actions, in its list item's menu, built from the model.
 */
final class PlanActionsData extends RecordActionsData
{
    private const string DELETE_LABEL = 'Delete';

    private const string DELETE_QUESTION = 'Delete this plan?';

    private const string DELETED = 'Plan deleted.';

    /**
     * Deleting the plan, once it is confirmed.
     */
    public static function fromPlan(Plan $plan): self
    {
        $delete = PageActionData::deleteThrough(
            self::DELETE_LABEL,
            DeletePlanCommand::class,
            $plan->id,
            self::DELETE_QUESTION,
            self::DELETED,
        );

        return self::of([$delete]);
    }
}
