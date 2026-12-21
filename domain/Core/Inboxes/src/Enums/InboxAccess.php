<?php

declare(strict_types=1);

namespace Domain\Core\Inboxes\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a member may do in an inbox: take part in it, or only read along.
 */
enum InboxAccess: string
{
    use ComparesSelf;
    case Full = 'full';
    case Read = 'read';

    /**
     * The access as a user chooses it.
     */
    public function label(): string
    {
        return match ($this) {
            self::Full => __('inboxes.access.full'),
            self::Read => __('inboxes.access.read'),
        };
    }
}
