<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\FinishTurnDispatch\FinishTurnDispatchCommand;
use App\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

/**
 * Settles a dispatch the claim still holds: a turn still reserved after its start is tried again shortly, and any
 * other dispatch is finished.
 */
#[Atomic]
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

        #[Optional, Bind('id'), Lock, Scoped(TurnDispatchResolver::HELD_BY)]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Generator<int, WaitTurnDispatchUntilCommand|FinishTurnDispatchCommand, mixed, void>
     */
    public function handle(SettleTurnDispatchCommand $command): Generator
    {
        $found = $this->dispatch->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $dispatch = $found->get();
        $turn = Option::fromValue($dispatch->turn);
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->isReserved());

        if ($reserved->isDefined()) {
            yield new WaitTurnDispatchUntilCommand($dispatch->id, self::SECONDS_BEFORE_RETRY);

            return;
        }

        yield new FinishTurnDispatchCommand($dispatch->id);
    }
}
