<?php

declare(strict_types=1);

namespace Domain\Plans\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a plan that is written through the Api carries the yes of a user.
 */
enum PlanApproval
{
    use ComparesSelf;

    /**
     * The plan waits for a user to approve it.
     */
    case LeftToUser;

    /**
     * The signed-in user just approved it; without one in this request the plan waits.
     */
    case OfSignedInUser;
}
