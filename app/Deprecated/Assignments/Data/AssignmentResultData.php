<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Data;

use App\Deprecated\Assignments\AssignmentOutcome;
use App\Deprecated\Assignments\Contracts\AssigneeSource;
use App\Deprecated\Support\AssignmentHolderReader;
use App\Deprecated\Support\AssignmentResult;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use App\Deprecated\Assignments\Data\AssignmentOutcomeData;
use App\Deprecated\Assignments\Data\RecordHolder;

/**
 * The answer to an assignment command: every record it covered with what happened to it, and how many changed. A
 * single-record command changes nothing under the record.
 *
 * @deprecated
 */
final class AssignmentResultData extends Data
{
    /**
     * @param  list<AssignmentOutcomeData>  $outcomes
     */
    public function __construct(
        #[DataCollectionOf(AssignmentOutcomeData::class)]
        public readonly array $outcomes,
        public readonly int $changed,
    ) {}

    /**
     * The change with the current holder of each record it touched.
     */
    public static function withHolders(AssignmentResult $change, AssigneeSource $assignees): self
    {
        return self::of($change, $assignees->holdersOf($change->currentAssignments()));
    }

    public static function of(AssignmentResult $change, AssignmentHolderReader $holders): self
    {
        $outcomes = array_map(
            fn (AssignmentOutcome $outcome) => self::outcomeData($outcome, $holders),
            $change->outcomes,
        );

        $changed = count($change->changes);

        return new self(
            $outcomes,
            $changed,
        );
    }

    private static function outcomeData(AssignmentOutcome $outcome, AssignmentHolderReader $holders): AssignmentOutcomeData
    {
        $record = RecordHolder::of($outcome->record, $holders->forRecord($outcome->record));

        return new AssignmentOutcomeData($record, $outcome->type);
    }
}
