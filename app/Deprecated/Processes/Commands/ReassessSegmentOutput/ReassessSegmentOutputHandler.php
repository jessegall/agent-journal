<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\ReassessSegmentOutput;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;
use App\Deprecated\Processes\Concerns\FindsApprovedPairs;
use App\Deprecated\Processes\Dtos\ApprovedPair;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Exceptions\ReplayRefused;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\Option;
use App\Deprecated\Processes\Commands\ReassessSegmentOutput\ReassessSegmentOutputCommand;

/**
 * @deprecated
 */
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

        #[Lock]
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
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);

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
