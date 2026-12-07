<?php

declare(strict_types=1);

namespace App\Agents\Commands\SettleTurnDispatch;

use PhpOption\Option;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Enums\SessionTurnStatus;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;
use Carbon\CarbonImmutable;

final readonly class SettleTurnDispatchHandler implements CommandHandler
{
    /**
     * How long a turn still reserved after its start waits before the dispatcher tries it again.
     */
    private const int SECONDS_BEFORE_RETRY = 10;

    /**
     * @param  TurnDispatchResolver<TurnDispatch>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private TurnDispatchResolver $dispatch,

    ) {}

    public function handle(SettleTurnDispatchCommand $command): void
    {
        $found = $this->dispatch->withIdHeldBy($command->id, $command->claim)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $dispatch = $found->get();

        $turn = Option::fromValue($dispatch->turn);
        $reserved = $turn->filter(static fn (SessionTurn $started) => $started->isReserved());

        if ($reserved->isDefined()) {
            $dispatch->waitUntil(CarbonImmutable::now()->addSeconds(self::SECONDS_BEFORE_RETRY));

            return;
        }

        $dispatch->finish();
    }
}
