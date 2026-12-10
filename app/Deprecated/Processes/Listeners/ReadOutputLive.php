<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Listeners;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Listeners\InCommandTransaction;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Bus\Contracts\Events\Listener;
use App\Deprecated\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Deprecated\Processes\Concerns\FindsApprovedPairs;
use App\Deprecated\Processes\Events\SegmentRunCaptured;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Resolver\Attributes\Optional;
use PhpOption\Option;

/**
 * A committed chunk of a check's segment is read at once by the segment's approved reader; a segment with no approved pair is
 * left to its activity view.
 *
 * @deprecated
 */
#[InCommandTransaction]
final readonly class ReadOutputLive implements Listener
{
    use FindsApprovedPairs;

    /**
     * @param  ProcessRunResolver<Option<ProcessRun>>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
        private CommandBus $commands,

    ) {}

    public function handle(SegmentRunCaptured $captured): void
    {
        $found = $this->run->acrossActors()->acrossProjects()->byId($captured->runId)->resolve()->flatMap(static fn (ProcessRun $run) => $run->segmentOf($captured->segmentId));

        if ($found->isEmpty()) {
            return;
        }

        $segment = $found->get();

        if ($this->hasNoAssessment($segment)) {
            return;
        }

        $this->commands->run(new ReadSegmentLiveCommand($segment->id));
    }

    private function hasNoAssessment(SegmentRun $segment): bool
    {
        return $this->approvedPairOf($segment) === [];
    }
}
