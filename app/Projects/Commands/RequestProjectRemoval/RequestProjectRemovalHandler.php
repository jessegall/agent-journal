<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectRemoval;

use App\Bus\Contracts\CommandHandler;
use App\Projects\Events\ProjectRemovalRequested;
use App\Projects\Exceptions\ProjectInUse;
use App\Projects\Exceptions\ProjectOccupancyUncertain;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Sessions\SessionProjectResolver;
use App\Resolvers\Sessions\SessionTurnResolver;
use App\Support\Resolver\Attributes\Resolver;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Asks every session that holds the project and refuses when one works in it or did not answer.
 */
final readonly class RequestProjectRemovalHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private SessionProjectResolver $project,

        #[Resolver]
        private SessionTurnResolver $turn,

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
        $expected = $this->holderSessionIds($command->projectId);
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

    /**
     * The sessions that must answer before the project changes: every session admitted to a turn in it that still
     * runs and was not asked to leave, idle ones too.
     *
     * @return list<string>
     */
    private function holderSessionIds(string $projectId): array
    {
        $holders = $this->project->holderSessionIds($projectId)->resolve();
        $admitted = $this->turn->admittedLiveSessionIds()->resolve();
        $activeHolders = array_intersect($admitted, $holders);

        return array_values($activeHolders);
    }
}
