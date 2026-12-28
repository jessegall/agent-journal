<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * What an agent did in one run, the newest last, kept per run for the chat the run works in, and announced to the
 * members of that chat alone.
 */
final readonly class AgentActivityFeed
{
    /**
     * How many of a run's latest activities are kept.
     */
    private const int RECENT_LIMIT = 20;

    /**
     * How long a run's latest activities are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(
        private Dispatcher $events,
        private CacheManager $cache,
        private ChatViewerReader $viewers,
    ) {}

    /**
     * Adds the activity to its run's latest and sends those to the open pages of the run's chat.
     */
    public function add(RunOrigin $origin, ChatAgentActivityData $activity): void
    {
        $count = self::countKeyOf($origin);

        // Each activity gets a number of its own, so the commands of one pipeline, which start together, never replace
        // one another.
        $this->cache->add($count, 0, self::KEPT_SECONDS_LIMIT);

        $number = (int) $this->cache->increment($count);

        $this->cache->put(self::keyOf($origin, $number), $activity->toArray(), self::KEPT_SECONDS_LIMIT);

        $recent = $this->recentOf($origin);

        foreach (InboxSubject::inboxIdOf($origin->subject) as $inboxId) {
            $this->announce($inboxId, $origin->actorId, $recent);
        }
    }

    /**
     * The latest activities of the run, the newest last; none when it did nothing yet.
     *
     * @param  RunOrigin  $origin
     * @return list<ChatAgentActivityData>
     */
    public function recentOf(RunOrigin $origin): array
    {
        $newest = (int) $this->cache->get(self::countKeyOf($origin), 0);

        if ($newest === 0) {
            return [];
        }

        $keys = array_map(
            self::keyOf($origin, ?),
            range(max(1, $newest - self::RECENT_LIMIT + 1), $newest),
        );

        /**
         * @var array<string, array{key: string, actorId: string, title: string, subject: string|null}|null> $kept
         */
        $kept = $this->cache->many($keys);

        return array_values(ChatAgentActivityData::collect(array_values(array_filter($kept))));
    }

    /**
     * Forgets what the run did.
     */
    public function clear(RunOrigin $origin): void
    {
        $this->cache->forget(self::countKeyOf($origin));
    }

    /**
     * Sends every member of the chat but the agent its latest activities.
     *
     * @param  string  $inboxId
     * @param  string  $actorId
     * @param  list<ChatAgentActivityData>  $recent
     */
    private function announce(string $inboxId, string $actorId, array $recent): void
    {
        foreach ($this->viewers->idsOf($inboxId, $actorId) as $viewerId) {
            $this->events->dispatch(new ChatAgentActivityShown($viewerId, $inboxId, $recent));
        }
    }

    /**
     * The cache key of how many activities the run had.
     */
    private static function countKeyOf(RunOrigin $origin): string
    {
        return "activity:v3:{$origin->subject}:{$origin->actorId}:{$origin->runId}";
    }

    /**
     * The cache key of one activity of the run, by its number.
     */
    private static function keyOf(RunOrigin $origin, int $number): string
    {
        return self::countKeyOf($origin).":{$number}";
    }
}
