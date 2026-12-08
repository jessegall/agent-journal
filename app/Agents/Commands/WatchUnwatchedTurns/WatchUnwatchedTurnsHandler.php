<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchUnwatchedTurns;

use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Attributes\RunContext;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Enums\CommandEntry;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use Illuminate\Support\Collection;

#[RunContext(CommandEntry::DriverWorker, 'turn watch')]

/**
 * Queues a watch for each running turn whose watch stopped a minute or more ago.
 */
final readonly class WatchUnwatchedTurnsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('unwatchedTurns'), Scoped(AgentSessionResolver::WITH_UNWATCHED_TURNS)]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(WatchUnwatchedTurnsCommand $command): Generator
    {
        foreach ($this->sessions->resolve() as $session) {
            foreach ($session->unwatchedTurns as $turn) {
                yield AfterCommit::job(new WatchTurn($session->id, $turn->id));
            }
        }
    }
}
