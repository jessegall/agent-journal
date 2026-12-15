<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\ActorResolver;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Core\Inboxes\InboxesApi;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * What each agent ran in its current turn, the newest last, kept for a page that opens and sent to every open chat page.
 */
final readonly class AgentActivityFeed
{
    /**
     * How many of an agent's latest activities each broadcast carries.
     */
    private const int RECENT_LIMIT = 20;

    /**
     * How long one activity may hold, and wait for, the agent's list, in seconds; the commands of one pipeline start
     * together.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    /**
     * How long an agent's latest activities are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(
        private Dispatcher $events,
        private CacheManager $cache,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * Adds the activity to its agent's latest and sends them to the chat pages of the other members of its chats.
     */
    public function add(ChatAgentActivityData $activity): void
    {
        $lock = $this->cache->lock(self::keyOf($activity->actorId).':lock', self::LOCK_SECONDS_LIMIT);
        $recent = $lock->block(self::LOCK_SECONDS_LIMIT, fn (): array => $this->appended($activity));

        foreach ($this->viewerIdsOf($activity->actorId) as $viewerId) {
            $this->events->dispatch(new ChatAgentActivityShown($viewerId, $recent));
        }
    }

    /**
     * The latest activities of the agent's turn, the newest last; none when it ran nothing yet.
     *
     * @param  string  $actorId
     * @return list<ChatAgentActivityData>
     */
    public function recentOf(string $actorId): array
    {
        /**
         * @var list<array{key: string, actorId: string, program: string, arguments: string|null}> $kept
         */
        $kept = $this->cache->get(self::keyOf($actorId), []);

        $recent = ChatAgentActivityData::collect($kept);

        return array_values($recent);
    }

    /**
     * Forgets what the agent ran, as a new turn starts.
     */
    public function clear(string $actorId): void
    {
        $this->cache->forget(self::keyOf($actorId));
    }

    /**
     * Adds an activity to the agent's kept latest ones, for a caller that holds the agent's lock.
     *
     * @param  ChatAgentActivityData  $activity
     * @return list<ChatAgentActivityData>
     */
    private function appended(ChatAgentActivityData $activity): array
    {
        $recent = array_slice([...$this->recentOf($activity->actorId), $activity], -self::RECENT_LIMIT);
        $stored = array_map(self::arrayOf(...), $recent);

        $this->cache->put(self::keyOf($activity->actorId), $stored, self::KEPT_SECONDS_LIMIT);

        return $recent;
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
     * The members of the agent's chats who may see what it does, the agent left out.
     *
     * @param  string  $actorId
     * @return list<string>
     */
    private function viewerIdsOf(string $actorId): array
    {
        $agent = $this->actors->actorOf($actorId);
        $memberIds = [];

        foreach ($this->inboxes->forActor($agent) as $inbox) {
            array_push($memberIds, ...$this->inboxes->memberIdsOf($inbox->id));
        }

        return array_values(array_diff(array_unique($memberIds), [$actorId]));
    }

    /**
     * The cache key of an agent's latest activities.
     */
    private static function keyOf(string $actorId): string
    {
        return "chat-agent-activity:{$actorId}";
    }
}
