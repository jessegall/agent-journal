<?php

declare(strict_types=1);

namespace App\Agents\Commands\AdmitTurnDispatch;

use App\Agents\Commands\PrepareAgentTurn\PrepareAgentTurnCommand;
use App\Bus\Attributes\AtomicChildren;
use App\Bus\Child;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Enums\TurnAdmission;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;
use Generator;

#[AtomicChildren('A dispatch waits or settles with the admission of its turn.')]
final readonly class AdmitTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn waits while its session's live turn goes on before it is admitted again.
     */
    private const int SECONDS_BEHIND_LIVE_TURN = 1;

    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private TurnDispatchResolver $dispatch,

        #[Resolver]
        private SessionTurnResolver $turn,

    ) {}

    /**
     * @return Generator<int, PrepareAgentTurnCommand, TurnAdmission, bool>
     */
    public function handle(AdmitTurnDispatchCommand $command): Generator
    {
        $found = $this->dispatch->withIdHeldBy($command->id, $command->claim)->optional()->resolve();

        if ($found->isEmpty()) {
            return false;
        }

        return yield from $this->admit($found->get());
    }

    /**
     * Admits the held dispatch's turn: a turn already reserved stands, a turn already started or a dispatch with no
     * request finishes it, and otherwise the turn is prepared.
     *
     * @return Generator<int, PrepareAgentTurnCommand, TurnAdmission, bool>
     */
    private function admit(TurnDispatch $dispatch): Generator
    {
        $turn = $this->turn->option($dispatch->id)->resolve();
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->status === SessionTurnStatus::Reserved);

        if ($reserved->isDefined()) {
            return true;
        }

        if ($turn->isDefined() || $dispatch->request === null) {
            $dispatch->finish();

            return false;
        }

        $admission = (yield from Child::run(new PrepareAgentTurnCommand($dispatch->request)))->get();

        return $this->applyAdmission($dispatch, $admission);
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
}
