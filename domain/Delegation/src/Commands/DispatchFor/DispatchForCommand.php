<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchFor;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Delegation\Commands\DelegationCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;

/**
 * Dispatches work for a named parent from an event or job.
 *
 * @extends DelegationCommand<DispatchedAgentData>
 */
#[Atomic]
#[InternalCommand]
final readonly class DispatchForCommand extends DelegationCommand
{
    public function __construct(
        #[Target(Actor::class)]
        public string $parentActorId,
        public string $profileId,
        public DispatchAgentData $data,
    ) {}
}
