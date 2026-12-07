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
use App\Processes\Models\ResultReceipt;
use App\Processes\Models\SegmentRun;
use App\Resolvers\Processes\ReaderRevisionResolver;
use App\Shell\ActiveRuleSet;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Assesses an ended segment with the active approved pair of its operation: the reader replayed over the retained bytes
 * from the first byte into its own position, the validator, a new assessment linked to the one it replaces, and a
 * receipt only from a valid one. Nothing is run again.
 */
final readonly class SegmentAssessor
{
    public function __construct(

        // ----------[ Dependencies ]----------

        private ActiveRuleSet $rules,
        private ReaderReplay $replays,
        private EvidenceValidator $validator,
        private ReceiptPublisher $publisher,
        private ResultFrameFactory $replies,
        private RunUpdateSender $updates,

    ) {}

    /**
     * The approved pair of the segment's operation, or none when it is no check with an approved proven reader.
     *
     * @return list<ApprovedPair>
     */
    public function pairOf(SegmentRun $segment): array
    {
        $approved = $this->rules->approvedFor($segment->operation);

        if ($this->hasNoReaderApproval($approved)) {
            return [];
        }

        $readerRevisionId = $approved[0]->reader_approvals->items()[0]->readerRevisionId;
        $reader = ReaderRevisionResolver::one($readerRevisionId)->resolve();

        return [new ApprovedPair($approved[0], $approved[0]->payload->contracts[0], $reader)];
    }

    /**
     * The receipt of the new assessment, none when it found problems.
     *
     * @return Option<ResultReceipt>
     */
    public function assess(SegmentRun $segment, ApprovedPair $pair): Option
    {
        $replayed = $this->replays->replay($pair->reader, $pair->contract, $segment);
        $this->rewindReader($segment, $pair, $replayed->consumed);
        $validation = $this->validator->validate($segment, $replayed->result, $replayed->consumed, $pair->contract);
        $run = $segment->run;
        $result = $this->newAssessment($run, $segment, $pair, $replayed, $validation);

        return $this->publishAssessment($run, $segment, $result, $validation);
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
        $previous = $segment->currentAssessment();

        return $segment->createOutputAssessment($run, $pair->declaration, $pair->reader, $replayed, $validation, $previous);
    }

    private function rewindReader(SegmentRun $segment, ApprovedPair $pair, ReaderCheckpoint $checkpoint): void
    {
        $existing = Option::fromValue($segment->positionFor($pair->reader, PositionPurpose::Replay)->first());
        $readerPosition = $existing->getOrCall(fn (): ReaderPosition => $segment->createReaderPosition($pair->reader, PositionPurpose::Replay, $checkpoint));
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

    /** @return Option<ResultReceipt> */
    private function publishAssessment(
        ProcessRun $run,
        SegmentRun $segment,
        OutputAssessment $result,
        OutputValidation $validation,
    ): Option {
        $this->updates->settled($segment);

        if (! $validation->isValid()) {
            $this->notifyInvalid($run, $segment, $result, $validation);

            return None::create();
        }

        $verified = $this->validator->verify($result);
        $published = $this->publisher->publish($verified);

        return Some::create($published);
    }

    /**
     * @param  array<array-key, mixed>  $approved
     *
     * @phpstan-assert-if-false !=array{} $approved
     */
    private function hasNoReaderApproval(array $approved): bool
    {
        return $approved === []
            || $approved[0]->payload->contracts === []
            || $approved[0]->reader_approvals->items() === [];
    }
}
