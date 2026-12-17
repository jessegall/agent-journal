<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\DispatchAgent;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Profiles\ProfilesDomain;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\DispatchAgentData;

/**
 * Starts a journal subagent of the calling agent on a profile, with its work as the first message of their inbox and
 * a share of the checkout the caller's run mounted; a repeated request gives back the first receipt.
 */
#[Atomic]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final readonly class DispatchAgentCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public string $profileId,
        public DispatchAgentData $data,
    ) {}
}
