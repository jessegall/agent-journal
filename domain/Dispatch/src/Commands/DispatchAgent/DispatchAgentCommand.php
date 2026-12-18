<?php

declare(strict_types=1);

namespace Domain\Dispatch\Commands\DispatchAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Dispatch\Commands\DispatchCommand;
use Domain\Dispatch\Data\DispatchAgentData;
use Domain\Dispatch\Data\DispatchedAgentData;

/**
 * Starts a journal subagent of the calling agent on a profile, with its work as the first message of their inbox and
 * a share of the checkout the caller's run mounted; a repeated request gives back the first receipt.
 *
 * @extends DispatchCommand<DispatchedAgentData>
 */
#[Atomic]
final readonly class DispatchAgentCommand extends DispatchCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $profileId,
        public DispatchAgentData $data,
    ) {}
}
