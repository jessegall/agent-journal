<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\Commands\StartAgentSessionTurn\StartAgentSessionTurnCommand;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Drivers\Enums\WorkAdmission;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Resolvers\Sessions\TurnDispatchResolver;
use App\Sessions\Commands\QueueTurnDispatch\QueueTurnDispatchCommand;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\Optional;
use Generator;
use PhpOption\Option;

/**
 * @deprecated
 */
#[Atomic]
final readonly class QueueTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     * @param  TurnDispatchResolver<Option<TurnDispatch>>  $dispatch
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private AgentSessionResolver $session,

        #[Optional]
        private TurnDispatchResolver $dispatch,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * Queues the turn and asks the dispatcher to start it, unless its driver holds the work for the session's own terminal.
     *
     * @return Generator<int, StartAgentSessionTurnCommand|QueueTurnDispatchCommand, mixed, void>
     */
    public function handle(QueueTurnCommand $command): Generator
    {
        $session = $this->session->byId($command->request->sessionId)->resolve();

        if ($session->isActive()) {
            yield new StartAgentSessionTurnCommand($session->id);
        }

        $admission = $this->drivers->get($session->driver_key)->workAdmission();

        if ($this->needsDispatch($admission, $command->request->id)) {
            yield new QueueTurnDispatchCommand($command->request);
        }
    }

    /**
     * Whether the journal runs the turn and no dispatch was asked for it yet.
     */
    private function needsDispatch(WorkAdmission $admission, string $requestId): bool
    {
        return $admission === WorkAdmission::RunByJournal && ! $this->dispatch->byId($requestId)->exists();
    }
}
