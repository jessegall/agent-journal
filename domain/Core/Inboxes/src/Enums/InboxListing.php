<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether a chat stands in the lists of users.
 */
enum InboxListing: string
{
    use ComparesSelf;

    case Listed = 'listed';

    case Unlisted = 'unlisted';
}
