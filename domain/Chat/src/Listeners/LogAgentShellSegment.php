<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Events\ShellSegmentStarted;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\MarkPreviewFilter;

/**
 * Adds each command an agent's shell starts to the activity of its run, as its program with its arguments,
 * for the status line of the chat the run works in.
 */
#[DisplayOnly]
final readonly class LogAgentShellSegment
{
    public function __construct(
        private ShellSegmentReader $segments,
        private DriverRunStore $runs,
        private MarkPreviewFilter $previews,
        private AgentActivityFeed $feed,
    ) {}

    /**
     * Adds the started segment to the activities of the run that runs it; one of a native child, which shows its own
     * work, and one whose run is not found are left out.
     */
    public function handle(ShellSegmentStarted $started): void
    {
        $segments = $this->segments->segment($started->segmentId)
            ->filterNot(static fn (ShellSegmentTime $segment): bool => $segment->isOfSubagent);

        foreach ($segments as $segment) {
            foreach ($this->originOf($segment->callId) as $origin) {
                $line = $this->previews->runningLine($segment->text);

                $this->feed->add($origin, ChatAgentActivityData::ofLine($started->segmentId, $origin->actorId, $line));
            }
        }
    }

    /**
     * Where the run that made the shell call works; none for a call of no run.
     *
     * @param  string  $callId
     * @return Option<RunOrigin>
     */
    private function originOf(string $callId): Option
    {
        return $this->runs->findFirst(DriverRunFilters::byShellCall($callId))
            ->map(static fn (DriverRunContract $run): RunOrigin => $run->origin());
    }
}
