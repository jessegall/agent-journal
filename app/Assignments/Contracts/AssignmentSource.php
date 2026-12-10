<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AssignmentSet;
use App\Records\RecordIdPage;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;

/**
 * The current assignments the calling actor may see, read in bounded batches.
 *
 * @deprecated
 */
interface AssignmentSource
{
    /**
     * One page of the ids of records of one type the holder holds and the caller may see.
     */
    public function recordIdsFor(string $type, AssigneeIdentity $holder, IdListPage $page): RecordIdPage;

    /**
     * Every id of the records of one type the holder holds and the caller may see, page after page.
     *
     * @return list<string>
     */
    public function allRecordIdsFor(string $type, AssigneeIdentity $holder): array;

    /**
     * The visible assignments of at most 100 records.
     *
     * @param  list<RecordIdentity>  $records
     */
    public function assignmentsFor(array $records): AssignmentSet;
}
