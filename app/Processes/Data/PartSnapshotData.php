<?php

declare(strict_types=1);

namespace App\Processes\Data;

use App\Processes\Dtos\PartActivity;
use App\Processes\Models\OutputAssessment;
use App\Processes\Models\PartRun;
use App\Processes\Models\ReaderPosition;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One part of a run as a snapshot shows it: the four observations kept apart (lifecycle with its own end, capture,
 * the reader's live reading, the assessment and its receipt), with its activity.
 */
#[TypeScript]
final class PartSnapshotData extends Data
{
    /**
     * @param  array<string, int>  $bytes
     * @param  list<string>  $problems
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $operation,
        public readonly string $lifecycle,
        public readonly string $end,
        public readonly string $capture,
        public readonly bool $isOutputLost,
        public readonly int $elapsedSeconds,
        public readonly array $bytes,
        public readonly string|null $latestLine,
        #[Ulid]
        public readonly string|null $readerRevisionId,
        public readonly string $reading,
        #[Ulid]
        public readonly string|null $resultId,
        public readonly string|null $outcome,
        public readonly array $problems,
        #[Ulid]
        public readonly string|null $receiptId,
    ) {}

    /**
     * A part as its page shows it: the part's own record, its live activity, the live reader's position, the latest
     * assessment and the receipt that answers it, each null while there is none.
     */
    public static function of(
        PartRun $part,
        PartActivity $activity,
        ReaderPosition|null $position,
        OutputAssessment|null $result,
        string|null $receiptId,
    ): self {
        $partResource = $part->asResource();

        $endType = $partResource->endType;
        $end = $endType->hasStatus() ? "{$endType->value} {$partResource->endCode}" : $endType->value;
        $problems = $result === null ? [] : $result->problems->items();

        $readerRevisionId = $position?->reader_revision_id;
        $reading = $position === null ? 'no reader' : $position->interpretation->value;
        $resultId = $result?->id;
        $outcome = $result?->outcome->value;
        $problemCodes = array_map(fn (OutputProblem $problem) => $problem->code->value, $problems);

        return new self(
            $partResource->id,
            $partResource->operation,
            $activity->lifecycle,
            $end,
            $partResource->captureState->value,
            $partResource->captureState->isLost(),
            $activity->elapsedSeconds,
            $activity->bytes,
            $activity->latestLine,
            $readerRevisionId,
            $reading,
            $resultId,
            $outcome,
            $problemCodes,
            $receiptId,
        );
    }
}
