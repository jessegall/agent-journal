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
use Illuminate\Contracts\Cache\Repository;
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
     * How long an agent's latest commands are kept, in seconds.
     */
    private const int KEPT_SECONDS_LIMIT = 3600;

    public function __construct(
        private ShellSegmentCache $segments,
        private ShellLineReader $reader,
        private Dispatcher $events,
        private Repository $cache,
    ) {}

    /**
     * Broadcasts the started segment to every user.
     */
    public function handle(ShellSegmentStarted $started): void
    {
        $actor = $this->segments->actorOf($started->segmentId);
        $segment = $this->segments->segment($started->segmentId);

        if ($actor->isEmpty() || $segment->isEmpty()) {
            return;
        }

        $activity = $this->activityOf($started->segmentId, $actor->get(), $segment->get());
        $recent = $this->recentWith($activity);

        foreach (User::query()->pluck('id') as $userId) {
            $this->events->dispatch(new ChatAgentActivityShown((string) $userId, $recent));
        }
    }

    /**
     * The agent's latest commands with this one added last, kept for the next broadcast.
     *
     * @return list<ChatAgentActivityData>
     */
    private function recentWith(ChatAgentActivityData $activity): array
    {
        $key = "chat-agent-activity:{$activity->actorId}";
        /**
         * @var list<ChatAgentActivityData> $kept
         */
        $kept = $this->cache->get($key, []);
        $recent = array_slice([...$kept, $activity], -self::RECENT_LIMIT);
        $this->cache->put($key, $recent, self::KEPT_SECONDS_LIMIT);

        return $recent;
    }

    /**
     * The activity a segment shows: its program as written and the rest of its text.
     */
    private function activityOf(string $segmentId, string $actorId, ShellSegmentTime $segment): ChatAgentActivityData
    {
        $segments = $this->reader->read($segment->text, ShellDialect::Bash)->segments;

        if ($segments === [] || $segments[0]->program->isEmpty()) {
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
