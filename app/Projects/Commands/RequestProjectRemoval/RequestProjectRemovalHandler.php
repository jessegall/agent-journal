<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectRemoval;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Resolve;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Collection;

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
     * @param  AgentSessionResolver<Collection<int, AgentSession>>  $sessions
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolve(Resolve::COLLECTION)]
        private AgentSessionResolver $sessions,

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
        $projectId = $command->projectId;

        $request = new ProjectRemovalRequested($projectId);
        $expected = $this->sessions->resolve()->pluck('id')->all();
        $this->events->dispatch($request);

        if (array_diff($expected, $request->repliedSessionIds()) !== []) {
            throw ProjectOccupancyUncertain::forProject($projectId);
        }

        $this->assertNotBlocked($request);
    }

    /**
     * @throws ProjectInUse when an agent still works in the project
     */
    private function assertNotBlocked(ProjectRemovalRequested $request): void
    {
        $blocking = $request->blockingAgentIds();

        if ($blocking !== []) {
            $agents = AgentResolver::collection(...$blocking)->resolve()->sortBy('id');
            $names = array_values($agents->map(static fn (Agent $agent): string => $agent->name_with_id)->all());

            throw ProjectInUse::forAgents($request->projectId, $names);
        }
    }
}
