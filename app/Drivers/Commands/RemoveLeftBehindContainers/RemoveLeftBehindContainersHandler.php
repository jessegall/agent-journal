<?php

declare(strict_types=1);

namespace App\Drivers\Commands\RemoveLeftBehindContainers;

use App\Agents\Models\AgentSession;
use App\Bus\Contracts\CommandHandler;
use App\Docker\Contracts\DockerService as Docker;
use App\Drivers\AgentContainerService;
use App\Resolvers\Agents\AgentSessionResolver;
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
        $activeIds = self::activeSessionIdsAmong($sessionOfContainer);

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
    private static function activeSessionIdsAmong(array $sessionIds): array
    {
        $ids = array_values(array_unique($sessionIds));
        $found = AgentSessionResolver::collection($ids)->ignoringMissing()->resolve();
        $active = $found->filter(static fn (AgentSession $session) => $session->isActive());

        return array_values($active->pluck('id')->all());
    }
}
