<?php

declare(strict_types=1);

namespace App\Agents\Commands\WatchUnwatchedTurns;

use App\Agents\Jobs\WatchTurn;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;

/**
 * Queues a watch for each running turn whose watch stopped a minute or more ago.
 *
 * @deprecated
 */
final readonly class WatchUnwatchedTurnsHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('unwatchedTurns')]
        private AgentSessionResolver $sessions,

    ) {}

    /**
     * @return Generator<int, AfterCommit, mixed, void>
     */
    public function handle(WatchUnwatchedTurnsCommand $command): Generator
    {
        foreach ($this->sessions->havingUnwatchedTurns()->resolve() as $session) {
            foreach ($session->unwatchedTurns as $turn) {
                yield new WatchTurn($session->id, $turn->id);
            }
        }
    }
}
