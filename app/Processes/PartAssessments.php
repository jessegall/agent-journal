<?php

declare(strict_types=1);

namespace App\Processes;

use App\Bus\Answers\AnswerFrames;
use App\CommandRules\ActiveRules;
use App\Processes\Data\ApprovedPair;
use App\Processes\Data\OutputProblem;
use App\Processes\Events\EvidenceFoundInvalid;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ProcessRun;
use App\Processes\Models\ReaderPosition;
use App\Processes\Models\ReaderRevision;

/**
 * Assesses an ended part with the active approved pair of its operation: the reader replayed over the retained bytes
 * from the first byte into its own position, the validator, a new assessment linked to the one it replaces, and a
 * receipt only from a valid one. Nothing is run again.
 */
final readonly class PartAssessments
{
    public function __construct(
        private ActiveRules $rules,
        private ReaderReplay $replays,
        private EvidenceValidator $validator,
        private ReceiptPublisher $publisher,
        private AnswerFrames $answers,
        private RunUpdates $updates,
    ) {}

    /**
     * The approved pair of the part's operation, or none when it is no check with an approved proven reader.
     *
     * @return list<ApprovedPair>
     */
    public function pairOf(PartRun $part): array
    {
        $approved = $this->rules->approvedFor($part->operation);

        if ($approved === []
            || $approved[0]->payload->contracts === []
            || $approved[0]->reader_approvals->items() === []) {
            return [];
        }

        $reader = ReaderRevision::query()->findOrFail($approved[0]->reader_approvals->items()[0]->readerRevisionId);

        return [new ApprovedPair($approved[0], $approved[0]->payload->contracts[0], $reader)];
    }

    /**
     * The receipt id of the new assessment, or empty when it found problems.
     */
    public function assess(PartRun $part, ApprovedPair $pair): string
    {
        $replayed = $this->replays->replay($pair->reader, $pair->contract, $part);
        $readerPosition = ReaderPosition::findReplayOf($part, $pair->reader, $replayed->consumed);
        $readerPosition->rewindTo($replayed->consumed);
        $validation = $this->validator->validate($part, $replayed->result, $replayed->consumed, $pair->contract);
        $run = ProcessRun::findForAnyActor($part->process_run_id);
        $result = OutputAssessment::create($run, $part, $pair->declaration, $pair->reader, $replayed, $validation);
        $this->updates->settled($part);

        if (! $validation->isValid()) {
            $codes = array_map(fn (OutputProblem $problem) => $problem->code->value, $validation->problems);

            $actor = [
                (string) $run->actor_type,
                (string) $run->actor_id,
            ];

            $invalid = new EvidenceFoundInvalid($result->id, $part->id, $actor[0], $actor[1], $codes);
            $this->answers->afterCommit($invalid);

            return '';
        }

        return $this->publisher->publish($this->validator->verify($result))->id;
    }
}
