<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Assignments\AssignmentSet;
use App\Deprecated\Assignments\CursorPage;
use App\Deprecated\Support\Assign\AssigneeIdentity;
use App\Deprecated\Support\Assign\AssigneeName;
use App\Deprecated\Support\AssignmentHolderReader;
use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\IdListPage;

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
