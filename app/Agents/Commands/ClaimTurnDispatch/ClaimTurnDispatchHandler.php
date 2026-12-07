<?php

declare(strict_types=1);

namespace App\Agents\Commands\ClaimTurnDispatch;

use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(TurnDispatch::class, new PredicateScope('nextDue'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::DriverWorker, 'turn dispatch claim')]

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

        #[Optional, Lock(ReadLock::SkipLocked)]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Option<TurnDispatchClaim>
     */
    public function handle(ClaimTurnDispatchCommand $command): Option
    {
        $found = $this->dispatch->resolve();

        return $found->map(self::claimed(...));
    }

    private static function claimed(TurnDispatch $dispatch): TurnDispatchClaim
    {
        $dispatch->claim();

        return new TurnDispatchClaim($dispatch->id, (string) $dispatch->claim);
    }
}
