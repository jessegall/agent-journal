<?php

declare(strict_types=1);

namespace App\Resolvers\Dtos\Support;

use App\Support\Assign\AssigneeIdentity;

/**
 * The assignee a caller asks about.
 *
 * @deprecated
 */
final readonly class AssigneeSelection
{
    public function __construct(public AssigneeIdentity $assignee) {}
}
