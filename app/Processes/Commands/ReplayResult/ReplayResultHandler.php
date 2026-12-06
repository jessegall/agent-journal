<?php

declare(strict_types=1);

namespace App\Processes\Commands\ReplayResult;

use App\Bus\Contracts\CommandHandler;
use App\Processes\Dtos\ApprovedPair;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\RunMode;
use App\Processes\Exceptions\ReplayRefused;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\SegmentRun;
use App\Processes\ProcessAdministration;
use App\Processes\SegmentAssessor;
use App\Resolvers\Processes\OutputAssessmentResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Shell\RuleRevisionResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Replays only a finished normal segment whose operation's contract is still the one it ran under, so a repaired reader
 * can give it a result without running anything again; the original assessment stays as it was.
 */
final readonly class ReplayResultHandler implements CommandHandler
{
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProcessRunResolver $run,

        #[Resolver]
        private OutputAssessmentResolver $assessment,

        #[Resolver]
        private RuleRevisionResolver $revision,

        // ----------[ Dependencies ]----------

        private ProcessAdministration $administration,
        private SegmentAssessor $assessments,

    ) {}

    /**
     * @throws ReplayRefused
     */
    public function handle(ReplayResultCommand $command): string
    {
        $segment = SegmentRun::ownedForUpdate($command->segmentRunId);
        $run = $this->run->forAnyoneWithId($segment->process_run_id)->one()->resolve();
        $this->assertReplayable($command, $segment, $run);

        $pairs = $this->assessments->pairOf($segment);

        if ($pairs === []) {
            throw ReplayRefused::noPair($segment->operation);
        }

        $this->assertSameContract($segment, $pairs[0]);

        return $this->assessments->assess($segment, $pairs[0]);
    }

    /**
     * @throws ReplayRefused
     */
    private function assertSameContract(SegmentRun $segment, ApprovedPair $pair): void
    {
        $found = $this->assessment->latestFor($segment)->optional()->resolve();

        if ($found->isEmpty()) {
            return;
        }

        $previous = $found->get();

        $assessedUnder = $this->revision->one($previous->rule_revision_id)->resolve()->payload->contracts;

        if ($assessedUnder === [] || $assessedUnder[0]->digest() !== $pair->contract->digest()) {
            throw ReplayRefused::contractChanged($segment->id);
        }
    }

    private function assertReplayable(ReplayResultCommand $command, SegmentRun $segment, ProcessRun $run): void
    {
        $actor = $command->dispatchedBy();

        if (! $this->administration->isGrantedToCaller() && ! $run->isByActor($actor)) {
            throw ReplayRefused::ofAnotherActor($segment->id);
        }

        if ($run->mode !== RunMode::Normal) {
            throw ReplayRefused::evidenceRun($segment->id);
        }

        if ($segment->lifecycle !== LifecycleStatus::Ended) {
            throw ReplayRefused::notEnded($segment->id);
        }
    }
}
