<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use Domain\Core\Agents\Events\AgentWaitCreated;
use Domain\Core\Agents\Events\AgentWaitEvent;
use Illuminate\Contracts\Cache\Repository;
use PhpOption\Option;

/**
 * Keeps what each agent says it waits for, so the chat's agent bar can show it until the wait ends.
 */
final readonly class ShowAgentWait
{
    /**
     * How long a wait is kept, in seconds, should its end never arrive.
     */
    private const int KEPT_SECONDS_LIMIT = 86400;

    public function __construct(private Repository $cache) {}

    /**
     * Keeps the title of a wait that began, and forgets it when the wait ends.
     */
    public function handle(AgentWaitEvent $event): void
    {
        $key = $this->waitKey($event->actorId);

        if ($event instanceof AgentWaitCreated) {
            $this->cache->put($key, $event->title, self::KEPT_SECONDS_LIMIT);

            return;
        }

        $this->cache->forget($key);
    }

    /**
     * The title of what the agent waits for; none while it waits for nothing.
     *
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
