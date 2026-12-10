<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Data;

use App\Deprecated\Processes\Dtos\SegmentActivity;
use App\Deprecated\Processes\Enums\SegmentEndType;
use App\Deprecated\Processes\Models\OutputAssessment;
use App\Deprecated\Processes\Models\ReaderPosition;
use App\Deprecated\Processes\Models\SegmentRun;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Processes\Data\OutputProblem;

/**
 * One segment of a run as a snapshot shows it: the four observations kept apart (lifecycle with its own end, capture,
 * the reader's live reading, the assessment and its receipt), with its activity.
 *
 * @deprecated
 */
#[TypeScript]
final class SegmentSnapshotData extends Data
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
        public readonly string|null $receiptId = null,
    ) {}

    /**
     * A segment as its page shows it: the segment's own record, its live activity, the live reader's position, the latest
     * assessment and the receipt that answers it, each null while there is none.
     */
    public static function of(
        SegmentRun $segment,
        SegmentActivity $activity,
        ReaderPosition|null $position = null,
        OutputAssessment|null $result = null,
        string|null $receiptId = null,
    ): self {
        $segmentResource = $segment->asResource();

        $end = self::endOf($segmentResource->endType, $segmentResource->endCode);
        $readerRevisionId = $position?->reader_revision_id;
        $reading = $position === null ? 'no reader' : $position->interpretation->value;
        $resultId = $result?->id;
        $outcome = $result?->outcome->value;
        $problemCodes = self::problemCodes($result);

        return new self(
            $segmentResource->id,
            $segmentResource->operation,
            $activity->lifecycle,
            $end,
            $segmentResource->captureState->value,
            $segmentResource->captureState->isLost(),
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

    /** @return list<string> */
    private static function problemCodes(OutputAssessment|null $result = null): array
    {
        $problems = $result === null ? [] : $result->problems->items();

        return array_map(fn (OutputProblem $problem) => $problem->code->value, $problems);
    }

    private static function endOf(SegmentEndType $type, int $code): string
    {
        if ($type->hasStatus()) {
            return "{$type->value} {$code}";
        }

        return $type->value;
    }
}
