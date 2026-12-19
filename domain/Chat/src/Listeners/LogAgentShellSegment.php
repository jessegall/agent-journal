<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Contracts\DisplayOnly;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Events\ShellSegmentStarted;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Support\AgentActivityFeed;
use Domain\Chat\Support\MarkPreviewFilter;

/**
 * Adds each command an agent's shell starts to the activity of its run, as the safe name of its program, for the
 * status line of the chat the run works in.
 */
final readonly class LogAgentShellSegment implements DisplayOnly
{
    public function __construct(
        private ShellSegmentReader $segments,
        private DriverRunStore $runs,
        private MarkPreviewFilter $previews,
        private AgentActivityFeed $feed,
    ) {}

    /**
     * Adds the started segment to the activities of the run that runs it; a segment whose run is not found is left out.
     */
    public function handle(ShellSegmentStarted $started): void
    {
        foreach ($this->segments->segment($started->segmentId) as $segment) {
            foreach ($this->runs->originOfCall($segment->callId) as $origin) {
                $line = $this->previews->commandLine($segment->text);

                $this->feed->add($origin, ChatAgentActivityData::ofLine($started->segmentId, $origin->actorId, $line));
            }
        }
    }
}
