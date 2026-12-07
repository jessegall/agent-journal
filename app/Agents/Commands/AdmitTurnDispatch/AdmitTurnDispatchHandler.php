<?php

declare(strict_types=1);

namespace App\Agents\Commands\AdmitTurnDispatch;

use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Carbon\CarbonImmutable;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(TurnDispatch::class, new PredicateScope('heldBy', new Bind('claim')))]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'turn preparation')]

/**
 * Admits the turn of a dispatch the claim still holds: a reserved turn stands, a started turn or a dispatch with no
 * request finishes it, and otherwise the turn is prepared.
 */
final readonly class AdmitTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn waits while its session's live turn goes on before it is admitted again.
     */
    private const int SECONDS_BEHIND_LIVE_TURN = 1;

    /**
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('id'), Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    /**
     * @return Generator<int, PrepareAgentTurnCommand, TurnAdmission, bool>
     */
    public function handle(AdmitTurnDispatchCommand $command): Generator
    {
        $found = $this->dispatch->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        $dispatch = $found->get();
        $settled = self::resultWithoutPreparing($dispatch);

        if ($settled->isDefined()) {
            return $settled->get();
        }

        $admission = yield from Child::result(new PrepareAgentTurnCommand($dispatch->request));

        return $this->applyAdmission($dispatch, $admission);
    }

    /**
     * The result the dispatch has without preparing its turn: a reserved turn stands, and a started turn or a dispatch
     * with no request finishes it; none when its turn is still to prepare.
     *
     * @return Option<bool>
     */
    private static function resultWithoutPreparing(TurnDispatch $dispatch): Option
    {
        $turn = Option::fromValue($dispatch->turn);
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->isReserved());

        if ($reserved->isDefined()) {
            return Some::create(true);
        }

        if (self::needsNoTurnRequest($turn, $dispatch)) {
            $dispatch->finish();

            return Some::create(false);
        }

        return None::create();
    }

    private function applyAdmission(TurnDispatch $dispatch, TurnAdmission $admission): bool
    {
        if ($admission === TurnAdmission::Busy) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEHIND_LIVE_TURN));

            return false;
        }

        if ($admission === TurnAdmission::Closed) {
            $dispatch->finish();

            return false;
        }

        return true;
    }

    /** @param  \PhpOption\Option<*>  $turn */
    private static function needsNoTurnRequest(
        Option $turn,
        TurnDispatch $dispatch,
    ): bool {
        return $turn->isDefined() || $dispatch->request === null;
    }
}
