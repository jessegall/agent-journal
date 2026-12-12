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
use Illuminate\Contracts\Events\Dispatcher;
use PhpOption\None;
use PhpOption\Option;

/**
 * Sends every user the command an agent's shell started, split into its program and its arguments, for the chat's
 * status line.
 */
final readonly class ShowAgentActivity
{
    public function __construct(
        private ShellSegmentCache $segments,
        private ShellLineReader $reader,
        private Dispatcher $events,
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

        foreach (User::query()->pluck('id') as $userId) {
            $this->events->dispatch(new ChatAgentActivityShown((string) $userId, $activity));
        }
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
