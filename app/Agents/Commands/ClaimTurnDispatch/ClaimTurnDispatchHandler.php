<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Enums\ReadLock;
use PhpOption\Option;

/**
 * Claims the dispatch due longest that no other dispatcher holds, passing over those another change has locked.
 */
final readonly class ClaimTurnDispatchHandler implements CommandHandler
{
    /**
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock(ReadLock::SkipLocked), Scoped(TurnDispatchResolver::NEXT_DUE)]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Option<TurnDispatchClaim>
     */
    public function handle(ClaimTurnDispatchCommand $command): Option
    {
        $found = $this->dispatch->resolve();

        $claimed = $found->map($this->claim(...));

        return $claimed->map(TurnDispatchClaim::ofDispatch(...));
    }

    private function claim(TurnDispatch $dispatch): TurnDispatch
    {
        $dispatch->claim();

        return $dispatch;
    }
}
