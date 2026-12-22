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
     * How long one activity may hold, and wait for, the run's list, in seconds; the commands of one pipeline start
     * together.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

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
        $lock = $this->cache->lock(self::keyOf($origin).':lock', self::LOCK_SECONDS_LIMIT);

        $recent = $lock->block(self::LOCK_SECONDS_LIMIT, fn (): array => $this->append($origin, $activity));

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
        /**
         * @var list<array{key: string, actorId: string, title: string, subject: string|null}> $kept
         */
        $kept = $this->cache->get(self::keyOf($origin), []);

        return array_values(ChatAgentActivityData::collect($kept));
    }

    /**
     * Forgets what the run did.
     */
    public function clear(RunOrigin $origin): void
    {
        $this->cache->forget(self::keyOf($origin));
    }

    /**
     * Adds an activity to the run's kept latest ones, for a caller that holds the run's lock, and gives those.
     *
     * @param  RunOrigin  $origin
     * @param  ChatAgentActivityData  $activity
     * @return list<ChatAgentActivityData>
     */
    private function append(RunOrigin $origin, ChatAgentActivityData $activity): array
    {
        $recent = array_slice([...$this->recentOf($origin), $activity], -self::RECENT_LIMIT);
        $stored = array_map(self::arrayOf(...), $recent);

        $this->cache->put(self::keyOf($origin), $stored, self::KEPT_SECONDS_LIMIT);

        return $recent;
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
     * An activity as the cache keeps it: plain values, since the cache restores no objects.
     *
     * @param  ChatAgentActivityData  $activity
     * @return array<string, mixed>
     */
    private static function arrayOf(ChatAgentActivityData $activity): array
    {
        return $activity->toArray();
    }

    /**
     * The cache key of a run's latest activities, the same for adding, reading, locking and clearing them.
     */
    private static function keyOf(RunOrigin $origin): string
    {
        return "activity:v2:{$origin->subject}:{$origin->actorId}:{$origin->runId}";
    }
}
