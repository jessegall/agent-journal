<?php

declare(strict_types=1);

namespace App\Agents\Commands\AdmitTurnDispatch;

use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\FinishTurnDispatch\FinishTurnDispatchCommand;
use App\Sessions\Commands\WaitTurnDispatchUntil\WaitTurnDispatchUntilCommand;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Admits the turn of a dispatch the claim still holds: a reserved turn stands, a started turn or a dispatch with no
 * request finishes it, and otherwise the turn is prepared.
 */
final readonly class AdmitTurnDispatchHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * How long a turn waits while its session's live turn goes on before it is admitted again.
     */
    private const int SECONDS_BEHIND_LIVE_TURN = 1;

    /**
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock, Scoped(TurnDispatchResolver::HELD_BY)]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Generator<int, PrepareAgentTurnCommand|FinishTurnDispatchCommand|WaitTurnDispatchUntilCommand, TurnAdmission, bool>
     */
    public function handle(AdmitTurnDispatchCommand $command): Generator
    {
        $found = $this->dispatch->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $dispatch = $found->get();
        $turn = Option::fromValue($dispatch->turn);

        if ($this->hasReservedTurn($turn)) {
            return true;
        }

        if ($this->needsNoTurnRequest($turn, $dispatch)) {
            yield new FinishTurnDispatchCommand($dispatch->id);

            return false;
        }

        $admission = yield from $this->childResult(new PrepareAgentTurnCommand($dispatch->request));

        if ($admission === TurnAdmission::Busy) {
            yield new WaitTurnDispatchUntilCommand($dispatch->id, self::SECONDS_BEHIND_LIVE_TURN);

            return false;
        }

        if ($admission === TurnAdmission::Closed) {
            yield new FinishTurnDispatchCommand($dispatch->id);

            return false;
        }

        return true;
    }

    /**
     * Whether the dispatch already reserved its turn, which stands.
     *
     * @param  Option<SessionTurn>  $turn
     */
    private function hasReservedTurn(Option $turn): bool
    {
        return $turn->filter(static fn (SessionTurn $started) => $started->isReserved())->isDefined();
    }

    /**
     * @param  \PhpOption\Option<*>  $turn
     */
    private function needsNoTurnRequest(
        Option $turn,
        TurnDispatch $dispatch,
    ): bool {
        return $turn->isDefined() || $dispatch->request === null;
    }
}
