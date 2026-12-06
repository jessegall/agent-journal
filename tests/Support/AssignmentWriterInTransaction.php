<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Assignments\AssignmentGroup;
use App\Assignments\Contracts\AssignmentTransaction;
use App\Assignments\Contracts\AssignmentWriter;
use App\Assignments\StoredAssignmentWriter;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * Core's assignment writer with the repeatable-read transaction the command bus gives it in the application, for the
 * tests that judge the writer's own rules rather than the bus.
 */
final readonly class AssignmentWriterInTransaction implements AssignmentWriter
{
    public function __construct(private StoredAssignmentWriter $writer, private AssignmentTransaction $transaction) {}

    public function assign(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult
    {
        return $this->transaction->run(fn () => $this->writer->assign($record, $recipient))->get();
    }

    public function reassign(
        RecordIdentity $record,
        AssignmentReference $expected,
        AssigneeIdentity $recipient,
    ): AssignmentResult {
        return $this->transaction->run(fn () => $this->writer->reassign($record, $expected, $recipient))->get();
    }

    public function unassign(RecordIdentity $record, AssignmentReference $expected): AssignmentResult
    {
        return $this->transaction->run(fn () => $this->writer->unassign($record, $expected))->get();
    }

    public function assignUnfinished(AssigneeIdentity $recipient, AssignmentGroup $records): AssignmentResult
    {
        return $this->transaction->run(fn () => $this->writer->assignUnfinished($recipient, $records))->get();
    }

    public function reassignUnfinished(
        AssignmentReference $expectedRoot,
        AssigneeIdentity $recipient,
        AssignmentGroup $records,
    ): AssignmentResult {
        return $this->transaction->run(fn () => $this->writer->reassignUnfinished($expectedRoot, $recipient, $records))->get();
    }

    public function unassignUnfinished(AssignmentReference $expectedRoot, AssignmentGroup $records): AssignmentResult
    {
        return $this->transaction->run(fn () => $this->writer->unassignUnfinished($expectedRoot, $records))->get();
    }
}
