<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AssignmentGroup;
use App\Assignments\Exceptions\AssigneeUnavailable;
use App\Assignments\Exceptions\AssignmentConflict;
use App\Assignments\Exceptions\AssignmentRefused;
use App\Assignments\Exceptions\AssignmentRootFinished;
use App\Records\Exceptions\RecordUnavailable;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssignmentReference;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

/**
 * The one way to change who is responsible for a record. The admitted owner and a main agent may give work to any
 * eligible actor; no other agent may. A change of an existing holding names the reference it read, so a stale view
 * is refused.
 *
 * @throws AssignmentRefused
 * @throws AssigneeUnavailable
 * @throws RecordUnavailable
 * @throws AssignmentConflict
 * @throws AssignmentRootFinished
 */
interface AssignmentWriter
{
    /**
     * Gives an unheld record to the recipient; the same holder is unchanged, another holder is a conflict.
     */
    public function assign(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult;

    /**
     * Moves the record from the assignment it holds now, which must still be the expected one, to the recipient.
     */
    public function reassign(
        RecordIdentity $record,
        AssignmentReference $expected,
        AssigneeIdentity $recipient,
    ): AssignmentResult;

    /**
     * Releases the record; a record nobody holds is unchanged.
     */
    public function unassign(RecordIdentity $record, AssignmentReference $expected): AssignmentResult;

    /**
     * Gives a root record and every unfinished record its owner collects under it to the recipient. The root must be
     * unheld or held by the recipient; finished records are skipped and a finished root is refused. The collection
     * runs again when the transaction does, so it only touches the database.
     */
    public function assignUnfinished(AssigneeIdentity $recipient, AssignmentGroup $records): AssignmentResult;

    /**
     * Moves the group to the recipient when its root is still held as the caller saw it; finished records stay.
     */
    public function reassignUnfinished(
        AssignmentReference $expectedRoot,
        AssigneeIdentity $recipient,
        AssignmentGroup $records,
    ): AssignmentResult;

    /**
     * Releases the group when its root is still held as the caller saw it; finished records stay.
     */
    public function unassignUnfinished(AssignmentReference $expectedRoot, AssignmentGroup $records): AssignmentResult;
}
