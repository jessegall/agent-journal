<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Parsing\Enums\ShellDialect;
use App\Engine\Shell\Parsing\ShellLineReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use App\Engine\Shell\Segments\ShellSegmentCache;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Support\AgentActivityFeed;
use PhpOption\None;
use PhpOption\Option;

/**
 * Sends every user the commands an agent's shell started lately, the newest last, each split into its program and its
 * arguments, for the chat's status line; the whole list rides each broadcast, so commands started in one instant all
 * arrive although a live prop keeps only its newest value.
 */
final readonly class LogAgentShellSegment implements DisplayOnly
{
    public function __construct(
        private ShellSegmentCache $segments,
        private ShellLineReader $reader,
        private AgentActivityFeed $feed,
    ) {}

    /**
     * Adds the started segment to the activities of the agent that runs it.
     */
    public function handle(ShellSegmentStarted $started): void
    {
        $actor = $this->segments->actorOf($started->segmentId);
        $segment = $this->segments->segment($started->segmentId);
        $isSegmentGone = $actor->isEmpty() || $segment->isEmpty();

        if ($isSegmentGone) {
            return;
        }

        $this->feed->add($this->activityOf($started->segmentId, $actor->get(), $segment->get()));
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
