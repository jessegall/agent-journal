<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Illuminate\Contracts\Cache\Repository;
use PhpOption\Option;

/**
 * What each agent says it waits for, kept while it waits.
 */
final readonly class AgentWaitCache
{
    /**
     * How long a wait is kept, in seconds, should its end never arrive.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the title of what the agent waits for.
     */
    public function put(string $actorId, string $title): void
    {
        $this->cache->put($this->waitKey($actorId), $title, self::KEPT_SECONDS_LIMIT);
    }

    /**
     * Forgets what the agent waited for.
     */
    public function forget(string $actorId): void
    {
        $this->cache->forget($this->waitKey($actorId));
    }

    /**
     * The title of what the agent waits for; none while it waits for nothing.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function waitOf(string $actorId): Option
    {
        return Option::fromValue($this->cache->get($this->waitKey($actorId)));
    }

    /**
     * The cache key of an agent's wait.
     */
    private function waitKey(string $actorId): string
    {
        return "chat-agent-wait:{$actorId}";
    }
}
