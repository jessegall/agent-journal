<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(TurnDispatch::class, new PredicateScope('heldBy', new Bind('claim')))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::DriverWorker, 'turn dispatch settlement')]

/**
 * Settles a dispatch the claim still holds: a turn still reserved after its start is tried again shortly, and any
 * other dispatch is finished.
 */
final readonly class SettleTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn still reserved after its start waits before the dispatcher tries it again.
     */
    private const int SECONDS_BEFORE_RETRY = 10;

    /**
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(SettleTurnDispatchCommand $command): void
    {
        $found = $this->dispatch->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $dispatch = $found->get();

        $this->settle($dispatch);
    }

    private function settle(TurnDispatch $dispatch): void
    {
        $turn = Option::fromValue($dispatch->turn);
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->isReserved());

        if ($reserved->isDefined()) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_RETRY));

            return;
        }

        $dispatch->finish();
    }
}
