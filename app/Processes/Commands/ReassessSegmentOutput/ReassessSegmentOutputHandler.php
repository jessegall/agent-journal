<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReassessSegmentOutput;

use App\Actors\Contracts\AgentTextRenderer;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;
use App\Processes\Concerns\FindsApprovedPairs;
use App\Processes\Dtos\ApprovedPair;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\RunMode;
use App\Processes\Exceptions\ReplayRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Shell\ActiveRuleSet;
use App\Shell\ShellRuleRegistry;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use Generator;
use PhpOption\Option;

#[Atomic]

/**
 * Replays only a finished normal segment whose operation's contract is still the one it ran under, so a repaired reader
 * can give it a result without running anything again; the original assessment stays as it was.
 */
final readonly class ReassessSegmentOutputHandler implements CommandHandler
{
    use FindsApprovedPairs;
    use InteractsWithBus;

    /**
     * @param  ProcessRunResolver<ProcessRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('processRunId'), Lock, Scoped(ProcessRunResolver::ACROSS_ACTORS, ProcessRunResolver::ACROSS_PROJECTS)]
        private ProcessRunResolver $run,

        // ----------[ Dependencies ]----------

        private ShellRuleRegistry $startupRules,
        private ActiveRuleSet $activeRules,
        private AgentTextRenderer $texts,

    ) {}

    /**
     * @return Generator<int, RecordSegmentAssessmentCommand, mixed, Option<RecordIdentity>>
     *
     * @throws ReplayRefused
     */
    public function handle(ReassessSegmentOutputCommand $command): Generator
    {
        $segment = $this->run->resolve()->getSegmentRun($command->segmentRunId);

        $this->assertReplayable($segment);

        $pairs = $this->approvedPairOf($segment);

        if (! $this->hasPairs($pairs)) {
            throw ReplayRefused::noPair($segment->operation);
        }

        $this->assertSameContract($segment, $pairs[0]);

        return yield from $this->child(new RecordSegmentAssessmentCommand($segment->process_run_id, $segment->id));
    }

    /**
     * @throws ReplayRefused
     */
    private function assertSameContract(SegmentRun $segment, ApprovedPair $pair): void
    {
        $found = $segment->currentAssessment();

        if ($found->isEmpty()) {
            return;
        }

        $previous = $found->get();

        $previous->assertHasRuleRevision();
        $assessedUnder = $previous->ruleRevision->payload->contracts;

        if ($this->hasDifferentAssessmentContract($assessedUnder, $pair)) {
            throw ReplayRefused::contractChanged($segment->id);
        }
    }

    private function assertReplayable(SegmentRun $segment): void
    {
        $segmentId = $segment->id;

        if ($segment->run->mode !== RunMode::Normal) {
            throw ReplayRefused::evidenceRun($segmentId);
        }

        if ($segment->lifecycle !== LifecycleStatus::Ended) {
            throw ReplayRefused::notEnded($segmentId);
        }
    }

    /**
     * @param  array<array-key, mixed>  $pairs
     *
     * @phpstan-assert-if-true !array{} $pairs
     */
    private function hasPairs(array $pairs): bool
    {
        return $pairs !== [];
    }

    /**
     * @param  array<array-key, mixed>  $assessedUnder
     *
     * @phpstan-assert-if-false !=array{} $assessedUnder
     */
    private function hasDifferentAssessmentContract(array $assessedUnder, ApprovedPair $pair): bool
    {
        return $assessedUnder === [] || $assessedUnder[0]->digest() !== $pair->contract->digest();
    }
}
