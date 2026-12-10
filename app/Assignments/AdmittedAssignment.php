<?php

declare(strict_types=1);

namespace App\Assignments;

use App\Support\Assign\AssigneeIdentity;
use App\Support\Data\RecordIdentity;

/**
 * A public assignment admitted for writing: the record, the recipient the caller asked for and the holder that
 * recipient resolves to, itself or the desk it forwards to.
 *
 * @deprecated
 */
final readonly class AdmittedAssignment
{
    public function __construct(
        public RecordIdentity $record,
        public AssigneeIdentity $requested,
        public AssigneeIdentity $resolved,
    ) {}

    public function request(): AssignmentRequest
    {
        return new AssignmentRequest($this->requested, $this->resolved);
    }
}
