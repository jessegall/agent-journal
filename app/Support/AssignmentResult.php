<?php

declare(strict_types=1);

namespace App\Support;

use App\Assignments\AssignmentChange;
use App\Assignments\AssignmentOutcome;
use App\Assignments\AssignmentRequest;
use App\Assignments\AssignmentSet;
use App\Assignments\Enums\AssignmentOutcomeType;

/**
 * What a command did: one outcome for every record it was asked about, and only the actual changes.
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
     * The same result, naming who the request asked for and who holds the work.
     */
    public function forRequest(AssignmentRequest $request): self
    {
        return clone ($this, ['requests' => [...$this->requests, $request]]);
    }

    public function count(AssignmentOutcomeType $type): int
    {
        return count(array_filter($this->outcomes, fn (AssignmentOutcome $outcome) => $outcome->type === $type));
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
        $outcomes = array_merge(...array_map(fn (self $assignmentBatch) => $assignmentBatch->outcomes, $batches));
        $changes = array_merge(...array_map(fn (self $assignmentBatch) => $assignmentBatch->changes, $batches));
        $requests = array_merge(...array_map(fn (self $assignmentBatch) => $assignmentBatch->requests, $batches));

        return new self(
            $outcomes,
            $changes,
            $requests,
        );
    }

    /**
     * The assignments the covered records have after the command.
     */
    public function currentAssignments(): AssignmentSet
    {
        $assignments = array_values(
            array_filter(array_map(fn (AssignmentOutcome $outcome) => $outcome->current, $this->outcomes)),
        );

        return new AssignmentSet(
            $assignments,
        );
    }
}
