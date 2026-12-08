<?php

declare(strict_types=1);

namespace App\Assignments\Dtos\Support;

use App\Support\Assign\AssigneeIdentity;

/**
 * The assignee a caller asks about.
 */
final readonly class AssigneeSelection
{
    public function __construct(public AssigneeIdentity $assignee) {}
}
