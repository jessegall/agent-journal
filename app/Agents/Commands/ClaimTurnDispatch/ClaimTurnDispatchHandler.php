<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ClaimTurnDispatchHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private TurnDispatchResolver $turnDispatchResolver) {}

    public function handle(ClaimTurnDispatchCommand $command): TurnDispatchClaim|null
    {
        $found = $this->turnDispatchResolver->nextDueLocked()->optional()->resolve();

        if ($found->isEmpty()) {
            return null;
        }

        $dispatch = $found->get();

        $dispatch->claim();

        return new TurnDispatchClaim($dispatch->id, (string) $dispatch->claim);
    }
}
