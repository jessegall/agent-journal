<?php

declare(strict_types=1);

namespace App\Agents\Commands\QueueTurn;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Drivers\DriverService;
use App\Drivers\Enums\WorkAdmission;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Models\TurnDispatch;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;

// ----------[ Resolver Scopes ]----------

#[Scoped(AgentSession::class, [
    new IdScope(new EntryValue('command.request.sessionId')),
])]

// ----------[ Class ]----------

final readonly class QueueTurnHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<AgentSession>  $session
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE)]
        private AgentSessionResolver $session,

        // ----------[ Dependencies ]----------

        private DriverService $drivers,

    ) {}

    /**
     * Queues the turn and asks the dispatcher to start it, unless its driver holds the work for the session's own terminal.
     */
    public function handle(QueueTurnCommand $command): void
    {
        $session = $this->session->resolve();
        $session->queueTurn();
        $admission = $this->drivers->get($session->driver_key)->workAdmission();

        if ($admission === WorkAdmission::RunByJournal) {
            TurnDispatch::create($command->request);
        }
    }
}
