<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestProjectRemoval;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Events\ProjectRemovalRequested;
use App\Deprecated\Projects\Exceptions\ProjectInUse;
use App\Deprecated\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Deprecated\Resolvers\Agents\AgentResolver;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Generator;
use Illuminate\Support\Collection;
use App\Deprecated\Projects\Commands\RequestProjectRemoval\RequestProjectRemovalCommand;

/**
 * Asks every session that holds the project and refuses when one works in it or did not answer.
 *
 * @deprecated
 */
final readonly class RequestProjectRemovalHandler implements CommandHandler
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
     * Asks every session that holds the project before it changes: each holder's project state answers while the
     * question is dispatched, one that works in it refuses, and a holder that did not answer refuses too.
     *
     * @throws ProjectOccupancyUncertain when a holding session did not answer
     * @throws ProjectInUse when an agent still works in the project
     */
    public function handle(RequestProjectRemovalCommand $command): Generator
    {
        $projectId = $command->projectId;

        $request = new ProjectRemovalRequested($projectId);
        $expected = $this->sessions->staying()->holdingProject($command->projectId)->withTakenTurns()->resolve()->pluck('id')->all();

        yield $request;

        if ($this->hasUnansweredSessions($expected, $request)) {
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

        if ($this->hasBlockingRecords($blocking)) {
            $agents = AgentResolver::collection($blocking)->resolve()->sortBy('id');
            $names = [];

            foreach ($agents as $agent) {
                $names[] = $agent->name_with_id;
            }

            throw ProjectInUse::forAgents($request->projectId, $names);
        }
    }

    /** @phpstan-assert-if-true !array{} $blocking */
    private function hasBlockingRecords(mixed $blocking): bool
    {
        return $blocking !== [];
    }

    /** @param  array<array-key, mixed>  $expected */
    private function hasUnansweredSessions(array $expected, ProjectRemovalRequested $request): bool
    {
        return array_diff($expected, $request->repliedSessionIds()) !== [];
    }
}
