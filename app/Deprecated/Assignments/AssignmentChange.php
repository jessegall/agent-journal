<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * One record whose holder actually changed, with its assignment before and after.
 *
 * @deprecated
 */
final readonly class AssignmentChange
{
    public function __construct(
        public RecordIdentity $record,
        public Assignment|null $before = null,
        public Assignment|null $after = null,
    ) {}
}
