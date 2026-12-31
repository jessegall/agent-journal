<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerFacts;

/**
 * A trigger that happens to one actor.
 */
interface ActorTrigger extends Trigger
{
    /**
     * Whether what happened to the actor meets the condition.
     */
    public function matches(TriggerFacts $facts, TriggerConditionData $condition): bool;
}
