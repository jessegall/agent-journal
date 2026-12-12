<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Segments\Dtos\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use App\Models\User;
use Domain\Chat\Broadcasts\ChatAgentActivityShown;
use Domain\Chat\Data\ChatAgentActivityData;
use Illuminate\Cache\CacheManager;
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Option;

/**
 * Sends every user the commands an agent's shell started lately, the newest last, each split into its program and its
 * arguments, for the chat's status line; the whole list rides each broadcast, so commands started in one instant all
 * arrive although a live prop keeps only its newest value.
 */
final readonly class ShowAgentActivity
{
    /**
     * How many of an agent's latest commands each broadcast carries.
     */
    private const int RECENT_LIMIT = 20;

    /**
     * How long one segment's start may hold, and wait for, the agent's list, in seconds; segments of one pipeline start
     * together.
     */
    private const int LOCK_SECONDS_LIMIT = 5;

    /**
     * How long an agent's latest commands are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(
        private ShellSegmentCache $segments,
        private ShellLineReader $reader,
        private Dispatcher $events,
        private CacheManager $cache,
    ) {}

    /**
     * Broadcasts the started segment to every user.
     */
    public function handle(ShellSegmentStarted $started): void
    {
        $actor = $this->segments->actorOf($started->segmentId);
        $segment = $this->segments->segment($started->segmentId);
        $isSegmentGone = $actor->isEmpty() || $segment->isEmpty();

        if ($isSegmentGone) {
            return;
        }

        $activity = $this->activityOf($started->segmentId, $actor->get(), $segment->get());
        $recent = $this->recentWith($activity);
        $this->broadcastToEveryUser($recent);
    }

    /**
     * Sends the agent's latest commands to every user's chat pages.
     *
     * @param  list<ChatAgentActivityData>  $recent
     */
    private function broadcastToEveryUser(array $recent): void
    {
        foreach (User::query()->pluck('id') as $userId) {
            $shown = new ChatAgentActivityShown((string) $userId, $recent);
            $this->events->dispatch($shown);
        }
    }

    /**
     * The latest commands an agent started, the newest last; none when it started none lately.
     *
     * @return list<ChatAgentActivityData>
     */
    public function recentOf(string $actorId): array
    {
        /**
         * @var list<array{key: string, actorId: string, program: string, arguments: string|null}> $kept
         */
        $kept = $this->cache->get($this->recentKey($actorId), []);

        $recent = ChatAgentActivityData::collect($kept);

        return array_values($recent);
    }

    /**
     * The agent's latest commands with this one added last, kept for the next broadcast.
     *
     * @return list<ChatAgentActivityData>
     */
    private function recentWith(ChatAgentActivityData $activity): array
    {
        $lock = $this->cache->lock($this->recentKey($activity->actorId).':lock', self::LOCK_SECONDS_LIMIT);

        return $lock->block(self::LOCK_SECONDS_LIMIT, fn (): array => $this->appended($activity));
    }

    /**
     * Adds a command to the agent's kept latest commands, for a caller that holds the agent's lock.
     *
     * @return list<ChatAgentActivityData>
     */
    private function appended(ChatAgentActivityData $activity): array
    {
        $recent = array_slice([...$this->recentOf($activity->actorId), $activity], -self::RECENT_LIMIT);
        $stored = array_map(self::arrayOf(...), $recent);
        $this->cache->put($this->recentKey($activity->actorId), $stored, self::KEPT_SECONDS_LIMIT);

        return $recent;
    }

    /**
     * A command as the cache keeps it: plain values, since the cache restores no objects.
     *
     * @return array<string, mixed>
     */
    private static function arrayOf(ChatAgentActivityData $activity): array
    {
        return $activity->toArray();
    }

    /**
     * The cache key of an agent's latest commands.
     */
    private function recentKey(string $actorId): string
    {
        return "chat-agent-activity:{$actorId}";
    }

    /**
     * The activity a segment shows: its program as written and the rest of its text.
     */
    private function activityOf(string $segmentId, string $actorId, ShellSegmentTime $segment): ChatAgentActivityData
    {
        $segments = $this->reader->read($segment->text, ShellDialect::Bash)->segments;

        $hasNoProgram = $segments === [] || $segments[0]->program->isEmpty();

        if ($hasNoProgram) {
            return new ChatAgentActivityData($segmentId, $actorId, $segment->text, None::create());
        }

        $end = $segments[0]->program->get()->span->end;
        $program = substr($segment->text, 0, $end);
        $rest = trim(substr($segment->text, $end));
        $arguments = Option::fromValue($rest)->filterNot(self::isBlank(...));

        return new ChatAgentActivityData($segmentId, $actorId, $program, $arguments);
    }

    /**
     * Whether a text is empty.
     */
    private static function isBlank(string $text): bool
    {
        return $text === '';
    }
}
