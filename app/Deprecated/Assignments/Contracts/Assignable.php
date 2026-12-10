<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments\Contracts;

use App\Deprecated\Support\Data\RecordIdentity;

/**
 * A record someone can be made responsible for, such as a task, a plan or a phase. It names itself by its stable link
 * alias and id, never by its model class.
 *
 * @deprecated
 */
interface Assignable
{
    /**
     * The record identity assignments of this record are kept under.
     */
    public function assignmentIdentity(): RecordIdentity;
}
