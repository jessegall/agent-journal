<?php

declare(strict_types=1);

namespace App\Agents\States\Delivery;

use App\States\Engine\Enums\StateEventStage;

/**
 * How far one state event's delivery got, so a failure is told with the stage it stopped in.
 *
 * @deprecated
 */
final class DeliveryProgress
{
    public StateEventStage $stage = StateEventStage::Collection;

    public function reach(StateEventStage $stage): void
    {
        $this->stage = $stage;
    }
}
