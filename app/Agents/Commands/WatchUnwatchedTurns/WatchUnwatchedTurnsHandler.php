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
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Generator;
use Illuminate\Support\Collection;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, new PredicateScope('withUnwatchedTurns'))]

// ----------[ Attributes ]----------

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

        #[Resolve(Resolve::COLLECTION), Load('unwatchedTurns')]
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
