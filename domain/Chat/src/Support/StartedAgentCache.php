<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Chat\Dto\StartedAgentOwner;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Illuminate\Cache\CacheManager;

/**
 * Keeps whom each agent another one started works for, and which agents nobody started, so the many steps of an agent do
 * not each read it. Both stay as they are from the moment the agent gets its parent.
 */
final readonly class StartedAgentCache
{
    /**
     * How long it is kept at most, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 300;

    public function __construct(private CacheManager $cache, private AgentsApi $agents) {}

    /**
     * The agent with the user it works for; none for an agent nobody started, or one that works for no user.
     *
     * @param  string  $actorId
     * @return Option<StartedAgentOwner>
     */
    public function ownerOf(string $actorId): Option
    {
        $kept = $this->cache->memo()->remember(
            self::keyOf($actorId),
            self::KEPT_SECONDS_LIMIT,
            fn (): array => $this->read($actorId)->map(get_object_vars(...))->getOrElse([]),
        );

        if ($kept === []) {
            return new None();
        }

        return new Some(StartedAgentOwner::from($kept));
    }

    /**
     * Forgets the agent, as it got a parent.
     */
    public function forget(string $actorId): void
    {
        $this->cache->memo()->forget(self::keyOf($actorId));
    }

    /**
     * The agent and its user; none when no page follows its steps.
     *
     * @param  string  $actorId
     * @return Option<StartedAgentOwner>
     */
    private function read(string $actorId): Option
    {
        foreach ($this->agents->findFirst(AgentFilters::forActors($actorId)->started()) as $agent) {
            foreach ($agent->ownerActorId as $userId) {
                return new Some(new StartedAgentOwner($agent->id, $userId));
            }
        }

        return new None();
    }

    /**
     * The cache key of the agent.
     */
    private static function keyOf(string $actorId): string
    {
        return "started-agent-owner:{$actorId}";
    }
}
