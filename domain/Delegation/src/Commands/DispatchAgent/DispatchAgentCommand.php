<?php

declare(strict_types=1);

namespace Domain\Delegation\Commands\DispatchAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Delegation\Commands\DelegationCommand;
use Domain\Delegation\Data\DispatchAgentData;
use Domain\Delegation\Data\DispatchedAgentData;
use Domain\Profiles\Models\Profile;

/**
 * Starts a journal child agent of the calling agent on a profile, with its work as the first message of their inbox and
 * a share of the checkout the caller's run mounted; a repeated request gives back the first receipt.
 *
 * @extends DelegationCommand<DispatchedAgentData>
 */
#[Atomic]
final readonly class DispatchAgentCommand extends DelegationCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public bool $usesRunHistory;

    public function __construct(
        #[Target(Profile::class)]
        public string $profileId,
        public DispatchAgentData $data,
    ) {
        $this->usesRunHistory = false;
    }

    /**
     * Allows a queued dispatch to use the parent's latest run between turns.
     */
    public function usingRunHistory(): self
    {
        return clone ($this, ['usesRunHistory' => true]);
    }
}
