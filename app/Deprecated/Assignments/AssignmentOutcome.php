<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Assignments\Enums\AssignmentOutcomeType;
use App\Deprecated\Support\Assign\Assignment;
use App\Deprecated\Support\Data\RecordIdentity;

/**
 * What a command did to one record it was asked about, with the record's assignment afterwards.
 *
 * @deprecated
 */
final readonly class AssignmentOutcome
{
    public function __construct(
        public RecordIdentity $record,
        public Assignment|null $current,
        public AssignmentOutcomeType $type,
    ) {}
}
