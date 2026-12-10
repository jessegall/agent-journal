<?php

declare(strict_types=1);

namespace App\Deprecated\Assignments;

use App\Deprecated\Support\Assign\AssigneeIdentity;

/**
 * Who a public assignment asked for and who holds the work as a result.
 *
 * @deprecated
 */
final readonly class AssignmentRequest
{
    public function __construct(
        public AssigneeIdentity $requested,
        public AssigneeIdentity $resolved,
    ) {}
}
