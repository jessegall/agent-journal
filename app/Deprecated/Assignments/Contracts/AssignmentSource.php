<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Assignments\AssignmentSet;
use App\Deprecated\Records\RecordIdPage;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;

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
