<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Commands\StopDepartingSessions;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Sessions\Jobs\StopDepartingSession;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Sessions\Commands\StopDepartingSessions\StopDepartingSessionsCommand;

/**
 * Queues the driver stop of each session in the next batch of departing ones.
 *
 * @deprecated
 */
final readonly class StopDepartingSessionsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, StopDepartingSession, mixed, void>
     */
    public function handle(StopDepartingSessionsCommand $command): Generator
    {
        foreach ($this->sessions->departingBatch()->resolve() as $session) {
            yield new StopDepartingSession($session->id);
        }
    }
}
