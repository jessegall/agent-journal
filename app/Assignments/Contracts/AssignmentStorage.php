<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\Assignment;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;
use Closure;
use PhpOption\Option;

/**
 * The assignment rows other Core areas read and change inside their own transaction: lock a record's current
 * assignment, give an unheld record to a holder, or release everything an actor holds.
 */
interface AssignmentStorage
{
    /**
     * The record's current assignment, its row locked for update.
     *
     * @return Option<Assignment>
     */
    public function lockCurrent(RecordIdentity $record): Option;

    /**
     * Gives an unheld record to the holder and answers the record's assignment afterwards: the new one, or the one
     * another transaction made first.
     */
    public function assignIfUnassigned(RecordIdentity $record, AssigneeIdentity $holder): Assignment;

    /**
     * Replaces the record's assignment with a new row for the holder, so the old reference no longer matches.
     */
    public function replace(Assignment $current, AssigneeIdentity $holder): Assignment;

    /**
     * Removes every assignment the actor holds, of every record type, for Core's retirement of that actor.
     */
    public function releaseAll(AssigneeIdentity $holder): AssignmentResult;

    /**
     * Releases the chosen subset of the holder's locked assignments.
     *
     * @param  Closure(list<Assignment>): list<Assignment>  $choose
     */
    public function releaseWhere(AssigneeIdentity $holder, Closure $choose): AssignmentResult;
}
