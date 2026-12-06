<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Results\ResultFrameFactory;
use App\Processes\Data\OutputProblem;
use App\Processes\Data\ReaderCheckpoint;
use App\Processes\Dtos\ApprovedPair;
use App\Processes\Dtos\OutputValidation;
use App\Processes\Dtos\ReplayedOutput;
use App\Processes\Enums\PositionPurpose;
use App\Processes\Events\EvidenceFoundInvalid;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\OutputAssessmentResolver;
use App\Resolvers\Processes\ProcessRunResolver;
use App\Resolvers\Processes\ReaderPositionResolver;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Shell\ActiveRuleSet;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Assesses an ended segment with the active approved pair of its operation: the reader replayed over the retained bytes
 * from the first byte into its own position, the validator, a new assessment linked to the one it replaces, and a
 * receipt only from a valid one. Nothing is run again.
 */
final readonly class SegmentAssessor
{
    public function __construct(
        private ActiveRuleSet $rules,
        private ReaderReplay $replays,
        private EvidenceValidator $validator,
        private ReceiptPublisher $publisher,
        private ResultFrameFactory $replies,
        private RunUpdateSender $updates,
        #[Resolver]
        private ProcessRunResolver $processRunResolver,
        #[Resolver]
        private ReaderPositionResolver $readerPositionResolver,
        #[Resolver]
        private ReaderRevisionResolver $readerRevisionResolver,
        #[Resolver]
        private OutputAssessmentResolver $outputAssessmentResolver,
    ) {}

    /**
     * The approved pair of the segment's operation, or none when it is no check with an approved proven reader.
     *
     * @return list<ApprovedPair>
     */
    public function pairOf(SegmentRun $segment): array
    {
        $approved = $this->rules->approvedFor($segment->operation);

        if ($approved === []
            || $approved[0]->payload->contracts === []
            || $approved[0]->reader_approvals->items() === []) {
            return [];
        }

        $readerRevisionId = $approved[0]->reader_approvals->items()[0]->readerRevisionId;
        $reader = $this->readerRevisionResolver->oneById($readerRevisionId)->resolve();

        return [new ApprovedPair($approved[0], $approved[0]->payload->contracts[0], $reader)];
    }

    /**
     * The receipt id of the new assessment, or empty when it found problems.
     */
    public function assess(SegmentRun $segment, ApprovedPair $pair): string
    {
        $replayed = $this->replays->replay($pair->reader, $pair->contract, $segment);
        $this->rewindReader($segment, $pair, $replayed->consumed);
        $validation = $this->validator->validate($segment, $replayed->result, $replayed->consumed, $pair->contract);
        $run = $this->processRunResolver->forAnyoneWithId($segment->process_run_id)->one()->resolve();
        $result = $this->newAssessment($run, $segment, $pair, $replayed, $validation);
        $this->updates->settled($segment);

        if (! $validation->isValid()) {
            $this->notifyInvalid($run, $segment, $result, $validation);

            return '';
        }

        return $this->publisher->publish($this->validator->verify($result))->id;
    }

    /**
     * The segment's next assessment, replacing the one it had.
     */
    private function newAssessment(
        ProcessRun $run,
        SegmentRun $segment,
        ApprovedPair $pair,
        ReplayedOutput $replayed,
        OutputValidation $validation,
    ): OutputAssessment {
        $previous = $this->outputAssessmentResolver->latestFor($segment)->optional()->resolve();

        return OutputAssessment::create($run, $segment, $pair->declaration, $pair->reader, $replayed, $validation, $previous);
    }

    private function rewindReader(SegmentRun $segment, ApprovedPair $pair, ReaderCheckpoint $checkpoint): void
    {
        ReaderPosition::create($segment, $pair->reader, PositionPurpose::Replay, $checkpoint);
        $readerPosition = $this->readerPositionResolver->forPurpose($segment, $pair->reader, PositionPurpose::Replay)->resolve();
        $readerPosition->rewindTo($checkpoint);
    }

    private function notifyInvalid(
        ProcessRun $run,
        SegmentRun $segment,
        OutputAssessment $result,
        OutputValidation $validation,
    ): void {
        $codes = array_map(fn (OutputProblem $problem) => $problem->code->value, $validation->problems);

        $actor = $run->author();

        $invalid = new EvidenceFoundInvalid($result->id, $segment->id, $actor, $codes);
        $this->replies->afterCommit($invalid);
    }
}
