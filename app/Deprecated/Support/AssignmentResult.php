<?php

declare(strict_types=1);

namespace App\Deprecated\Support;

use App\Deprecated\Assignments\AssignmentChange;
use App\Deprecated\Assignments\AssignmentOutcome;
use App\Deprecated\Assignments\AssignmentRequest;
use App\Deprecated\Assignments\AssignmentSet;
use App\Deprecated\Assignments\Enums\AssignmentOutcomeType;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * What a command did: one outcome for every record it was asked about, and only the actual changes.
 *
 * @deprecated
 */
final readonly class AssignmentResult
{
    /**
     * @param  list<AssignmentOutcome>  $outcomes
     * @param  list<AssignmentChange>  $changes
     * @param  list<AssignmentRequest>  $requests
     */
    public function __construct(
        public array $outcomes,
        public array $changes,
        public array $requests = [],
    ) {}

    /**
     * The record moved from one holder, or none, to another, or none.
     */
    public static function changed(RecordIdentity $record, Assignment|null $before = null, Assignment|null $after = null): self
    {
        return new self(
            [new AssignmentOutcome($record, $after, AssignmentOutcomeType::Changed)],
            [new AssignmentChange($record, $before, $after)],
        );
    }

    /**
     * The record kept the holder it had, or stayed unheld.
     */
    public static function unchanged(RecordIdentity $record, Assignment|null $current = null): self
    {
        return new self([new AssignmentOutcome($record, $current, AssignmentOutcomeType::Unchanged)], []);
    }

    /**
     * The same result, naming who the request asked for and who holds the work.
     */
    public function forRequest(AssignmentRequest $request): self
    {
        return clone ($this, ['requests' => [...$this->requests, $request]]);
    }

    public function count(AssignmentOutcomeType $type): int
    {
        $matching = array_filter($this->outcomes, fn (AssignmentOutcome $outcome) => $outcome->type === $type);

        return count($matching);
    }

    public function hasChanges(): bool
    {
        return $this->changes !== [];
    }

    /**
     * @param  list<self>  $batches
     */
    public static function combined(array $batches): self
    {
        $outcomeLists = array_map(fn (self $batch) => $batch->outcomes, $batches);
        $changeLists = array_map(fn (self $batch) => $batch->changes, $batches);
        $requestLists = array_map(fn (self $batch) => $batch->requests, $batches);

        $outcomes = array_merge(...$outcomeLists);
        $changes = array_merge(...$changeLists);
        $requests = array_merge(...$requestLists);

        return new self($outcomes, $changes, $requests);
    }

    /**
     * The assignments the covered records have after the command.
     */
    public function currentAssignments(): AssignmentSet
    {
        $current = array_map(fn (AssignmentOutcome $outcome) => $outcome->current, $this->outcomes);
        $assignments = array_filter($current);

        return new AssignmentSet(array_values($assignments));
    }
}
