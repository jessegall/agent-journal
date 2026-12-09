<?php

declare(strict_types=1);

namespace App\Drivers\Commands\RemoveLeftBehindContainers;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
use App\Support\IdList;
use Carbon\CarbonImmutable;

/**
 * Removes the agent containers an hour old whose session is not active in this journal.
 */
final readonly class RemoveLeftBehindContainersHandler implements CommandHandler
{
    public function __construct(
        private AgentContainerService $containers,
        private Docker $docker,
    ) {}

    public function handle(RemoveLeftBehindContainersCommand $command): void
    {
        $madeBefore = CarbonImmutable::now()->subHour();
        $sessionOfContainer = $this->containers->agentContainersMadeBefore($madeBefore);
        $activeIds = $this->activeSessionIdsAmong($sessionOfContainer);

        foreach ($sessionOfContainer as $containerId => $sessionId) {
            $isActive = in_array($sessionId, $activeIds, true);

            if (! $isActive) {
                $this->docker->removeContainer($containerId);
            }
        }
    }

    /**
     * The sessions among these that are active here; a session of another journal is not found.
     *
     * @param  array<string, string>  $sessionIds
     * @return list<string>
     */
    private function activeSessionIdsAmong(array|string ...$sessionIds): array
    {
        $flatSessionIds = IdList::flatten($sessionIds);

        $ids = array_values(array_unique($flatSessionIds));
        $found = AgentSessionResolver::collection($ids)->ignoringMissing()->resolve();
        $active = $found->filter(static fn (AgentSession $session) => $session->isActive());

        return array_values($active->pluck('id')->all());
    }
}
