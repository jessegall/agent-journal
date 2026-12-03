<?php

declare(strict_types=1);

namespace Domain\Plans\Events;

use App\Bus\Results\DefersUntilCommit;
use App\States\Contracts\Events\PlacesWork;
use App\States\Data\StackTarget;

final readonly class PlanWorkAccepted implements PlanEvent, PlacesWork
{
    use DefersUntilCommit;

    public function __construct(public StackTarget $target, public string $planId) {}
}
