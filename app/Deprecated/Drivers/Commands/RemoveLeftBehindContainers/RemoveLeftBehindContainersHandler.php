<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Commands\RemoveLeftBehindContainers;

use App\Agents\Models\AgentSession;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Engine\Docker\Contracts\DockerService as Docker;
use App\Deprecated\Drivers\AgentContainerService;
use App\Deprecated\Resolvers\Agents\AgentSessionResolver;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use App\Deprecated\Drivers\Commands\RemoveLeftBehindContainers\RemoveLeftBehindContainersCommand;

/**
 * Removes the agent containers an hour old whose session is not active in this journal.
 *
 * @deprecated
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
            if (! in_array($sessionId, $activeIds, true)) {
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
