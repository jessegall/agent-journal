<?php

declare(strict_types=1);

namespace App\Sessions\Commands\StopDepartingSessions;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Sessions\Jobs\StopDepartingSession;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

/**
 * Queues the driver stop of each session in the next batch of departing ones.
 */
final readonly class StopDepartingSessionsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Scoped(AgentSessionResolver::DEPARTING_BATCH)]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, StopDepartingSession, mixed, void>
     */
    public function handle(StopDepartingSessionsCommand $command): Generator
    {
        foreach ($this->sessions->resolve() as $session) {
            yield new StopDepartingSession($session->id);
        }
    }
}
