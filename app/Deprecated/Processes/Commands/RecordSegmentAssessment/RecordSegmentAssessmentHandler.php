<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Commands\RecordSegmentAssessment;

use App\Deprecated\Actors\Contracts\AgentTextRenderer;
use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Processes\Commands\CountRunUpdate\CountRunUpdateCommand;
use App\Deprecated\Processes\Concerns\FindsApprovedPairs;
use App\Deprecated\Processes\Data\ReaderCheckpoint;
use App\Deprecated\Processes\Dtos\ApprovedPair;
use App\Deprecated\Processes\Dtos\OutputValidation;
use App\Deprecated\Processes\Dtos\ReplayedOutput;
use App\Deprecated\Processes\Dtos\VerifiedOutput;
use App\Deprecated\Processes\Enums\PositionPurpose;
use App\Deprecated\Processes\Events\EvidenceFoundInvalid;
use App\Deprecated\Processes\EvidenceValidator;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ProcessRun;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\ReaderReplay;
use App\Deprecated\Resolvers\Processes\ProcessRunResolver;
use App\Deprecated\Shell\ActiveRuleSet;
use App\Deprecated\Shell\ShellRuleRegistry;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
use App\Deprecated\Processes\Commands\RecordSegmentAssessment\RecordSegmentAssessmentCommand;

/**
 * @deprecated
 */
#[Atomic]

/**
 * Assesses an ended segment with the active approved pair of its operation: the reader replayed over the retained bytes
 * from the first byte into its own position, the validator, a new assessment linked to the one it replaces, and a
 * receipt only from a valid one. Nothing is run again; a segment with no approved proven reader awaits its reader.
 */
final readonly class RecordSegmentAssessmentHandler implements CommandHandler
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
        private ReaderReplay $replays,
        private EvidenceValidator $validator,

    ) {}

    /**
     * @return Generator<int, CountRunUpdateCommand|AfterCommit, mixed, Option<ResultReceipt>>
     */
    public function handle(RecordSegmentAssessmentCommand $command): Generator
    {
        $segment = $this->run->acrossActors()->acrossProjects()->byId($command->processRunId)->resolve()->getSegmentRun($command->segmentRunId);
        $pairs = $this->approvedPairOf($segment);

        if ($this->hasNoPair($pairs)) {
            return None::create();
        }

        [$result, $validation] = $this->assessed($segment, $pairs[0]);

        yield new CountRunUpdateCommand($segment->process_run_id, $segment->id);

        if (! $validation->isValid()) {
            yield $this->afterCommit(new EvidenceFoundInvalid(
                $result->id,
                $segment->id,
                $segment->run->author(),
                $validation->problemCodes(),
            ));

            return None::create();
        }

        return Some::create($this->published($result));
    }

    /**
     * The segment's new assessment by the pair and its validation.
     *
     * @return array{0: OutputAssessment, 1: OutputValidation}
     */
    private function assessed(SegmentRun $segment, ApprovedPair $pair): array
    {
        $replayed = $this->replay($segment, $pair);
        $segment->loadMissing('chunks');

        $validation = $this->validator->validate(
            $segment->captured,
            $replayed->result,
            $replayed->consumed,
            $pair->contract,
        );

        $result = $this->newAssessment($segment, $pair, $replayed, $validation);

        return [
            $result,
            $validation,
        ];
    }

    /**
     * The receipt published from a valid assessment.
     */
    private function published(OutputAssessment $result): ResultReceipt
    {
        $result->assertValid();
        $evidence = $result->segmentRun->loadMissing('chunks')->captured;
        $this->validator->assertRunEvidence($evidence, $result->id);

        $verified = VerifiedOutput::ofAssessment($result);
        $run = $verified->run;
        $currentReceipt = $run->currentReceiptOf($verified->segment->id);
        $receipt = $run->createResultReceipt($verified, $verified->exitPolicyDigest());
        $currentReceipt->forAll(static fn (ResultReceipt $superseded) => $superseded->supersedeBy($receipt));

        return $receipt;
    }

    /**
     * @param  list<ApprovedPair>  $pairs
     */
    private function hasNoPair(array $pairs): bool
    {
        return $pairs === [];
    }

    /**
     * The pair's reader replayed over the segment's retained bytes, its replay position rewound to where it stopped.
     */
    private function replay(SegmentRun $segment, ApprovedPair $pair): ReplayedOutput
    {
        $replayed = $this->replays->replay(
            $pair->reader->asResource(),
            $pair->contract,
            $segment->recordedOutputs(),
            $segment->end,
        );

        $this->rewindReader($segment, $pair, $replayed->consumed);

        return $replayed;
    }

    /**
     * The segment's next assessment, replacing the one it had.
     */
    private function newAssessment(
        SegmentRun $segment,
        ApprovedPair $pair,
        ReplayedOutput $replayed,
        OutputValidation $validation,
    ): OutputAssessment {
        $previous = $segment->currentAssessment();

        return $segment->createOutputAssessment(
            $segment->run,
            $pair->declaration,
            $pair->reader,
            $replayed,
            $validation,
            $previous,
        );
    }

    private function rewindReader(SegmentRun $segment, ApprovedPair $pair, ReaderCheckpoint $checkpoint): void
    {
        $existing = Option::fromValue($segment->positionFor($pair->reader, PositionPurpose::Replay)->first());

        if ($existing->isDefined()) {
            $existing->get()->rewindTo($checkpoint);

            return;
        }

        $segment->createReaderPosition($pair->reader, PositionPurpose::Replay, $checkpoint)->rewindTo($checkpoint);
    }
}
