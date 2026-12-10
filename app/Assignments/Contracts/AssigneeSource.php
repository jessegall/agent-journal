<?php

declare(strict_types=1);

namespace App\Assignments\Contracts;

use App\Assignments\AssignmentSet;
use App\Assignments\CursorPage;
use App\Support\Assign\AssigneeIdentity;
use App\Support\Assign\AssigneeName;
use App\Support\AssignmentHolderReader;
use App\Support\Data\RecordIdentity;
use App\Support\IdListPage;

/**
 * The names actors are shown by and the actors of one type work may be given to, asked of each type's owner.
 *
 * @deprecated
 */
interface AssigneeSource
{
    /**
     * @param  list<AssigneeIdentity>  $actors
     * @return list<AssigneeName>
     */
    public function names(array $actors): array;

    /**
     * One page of the assignees of the type that may be given work.
     *
     * @return CursorPage<AssigneeName>
     */
    public function eligible(string $type, IdListPage $page): CursorPage;

    /**
     * The holders of a set of assignments with their names, read with one call per actor type.
     */
    public function holdersOf(AssignmentSet $assignments): AssignmentHolderReader;

    /**
     * The holders of the visible assignments of at most 100 records, with their names.
     *
     * @param  list<RecordIdentity>  $records
     */
    public function holdersOfRecords(array $records): AssignmentHolderReader;
}
