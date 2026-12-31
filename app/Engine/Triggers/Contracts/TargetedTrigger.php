<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Options\Option;
use App\Engine\Triggers\Data\TriggerConditionData;
use App\Engine\Triggers\Dto\TriggerTarget;

/**
 * A trigger whose condition points at something that can go away.
 */
interface TargetedTrigger extends Trigger
{
    /**
     * What the condition points at; none when that is gone.
     *
     * @param  TriggerConditionData  $condition
     * @return Option<TriggerTarget>
     */
    public function targetOf(TriggerConditionData $condition): Option;

    /**
     * Whether the actor may choose what the condition points at.
     */
    public function isChoosableBy(Actor $actor, TriggerConditionData $condition): bool;
}
