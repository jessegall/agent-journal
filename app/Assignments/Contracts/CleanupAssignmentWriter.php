<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Support\Assign\AssigneeIdentity;
use App\Support\AssignmentResult;
use App\Support\Data\RecordIdentity;

interface CleanupAssignmentWriter
{
    /**
     * Assigns the record to the recipient as maintenance, outside the journal's own rules for who may assign.
     */
    public function assignForCleanup(RecordIdentity $record, AssigneeIdentity $recipient): AssignmentResult;
}
