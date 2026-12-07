<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectRemoval;

use Illuminate\Support\Collection;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Bind;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

// ----------[ Scopes ]----------

#[Scoped(AgentSession::class, [
    new PredicateScope('staying'),
    new PredicateScope('holdingProject', new Bind('projectId')),
    new PredicateScope('withTakenTurns'),
])]

/**
 * Asks every session that holds the project and refuses when one works in it or did not answer.
 */
final readonly class RequestProjectRemovalHandler implements CommandHandler
{
    /**
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $holders
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private AgentSessionResolver $holders,

        #[Resolver]
        private AgentResolver $agent,

        // ----------[ Dependencies ]----------

        private Dispatcher $events,

    ) {}

    /**
     * Asks every session that holds the project before it changes: each holder's project state answers while the
     * question is dispatched, one that works in it refuses, and a holder that did not answer refuses too.
     *
     * @throws ProjectOccupancyUncertain when a holding session did not answer
     * @throws ProjectInUse when an agent still works in the project
     */
    public function handle(RequestProjectRemovalCommand $command): void
    {
        $request = new ProjectRemovalRequested($command->projectId);
        $expected = $this->holders->resolve()->modelKeys();
        $this->events->dispatch($request);

        if (array_diff($expected, $request->repliedSessionIds()) !== []) {
            throw ProjectOccupancyUncertain::forProject($command->projectId);
        }

        $this->refuseBlocked($request);
    }

    /**
     * @throws ProjectInUse when an agent still works in the project
     */
    private function refuseBlocked(ProjectRemovalRequested $request): void
    {
        $blocking = $request->blockingAgentIds();

        if ($blocking !== []) {
            throw ProjectInUse::forAgents($request->projectId, $this->agent->namesFor($blocking)->resolve());
        }
    }
}
