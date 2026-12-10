<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Assign;

use App\Deprecated\Support\Data\RecordIdentity;
use App\Deprecated\Support\Assign\AssignmentReference;
use App\Deprecated\Support\Assign\AssigneeIdentity;

/**
 * The one current holder of a record, with the reference a later change must name.
 *
 * @deprecated
 */
final readonly class Assignment
{
    public function __construct(
        public RecordIdentity $record,
        public AssignmentReference $reference,
    ) {}

    public function holder(): AssigneeIdentity
    {
        return $this->reference->holder;
    }

    public function isFor(RecordIdentity $record): bool
    {
        return $this->record->isSameAs($record);
    }
}
