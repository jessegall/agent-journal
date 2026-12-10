<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Agents\Contracts\Events\PushesWork;
use App\States\Data\StackTarget;
use App\Support\Data\RecordIdentity;
use Domain\Plans\Models\Plan;

/**
 * @deprecated
 */
final readonly class PlanWorkAccepted implements PlanEvent, PushesWork
{
    public function __construct(public StackTarget $target, public string $planId) {}

    public function requiredSubject(): RecordIdentity
    {
        return new RecordIdentity(Plan::linkType(), $this->planId);
    }
}
