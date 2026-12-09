<?php

declare(strict_types=1);

namespace App\Processes\Listeners;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\Events\Listener;
use App\Processes\Commands\ReadSegmentLive\ReadSegmentLiveCommand;
use App\Processes\Concerns\FindsApprovedPairs;
use App\Processes\Events\SegmentRunCaptured;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\ShellRuleRegistry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use PhpOption\Option;

/**
 * A committed chunk of a check's segment is read at once by the segment's approved reader; a segment with no approved pair is
 * left to its activity view.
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

        #[Optional, Bind, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,
        private CommandBus $commands,

    ) {}

    public function handle(SegmentRunCaptured $captured): void
    {
        $found = $this->run->resolve()->flatMap(static fn (ProcessRun $run) => $run->segmentOf($captured->segmentId));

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
