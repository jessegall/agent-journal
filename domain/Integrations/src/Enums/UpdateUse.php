<?php

declare(strict_types=1);

namespace Domain\Integrations\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Whether updates of the journal may fetch its private code with an account: only once the user of the account chose so.
 * Nobody has to choose for an account that is not known to read that code.
 */
enum UpdateUse: string
{
    use ComparesSelf;

    case NotRequested = 'not_requested';
    case Requested = 'requested';
    case Allowed = 'allowed';
    case Refused = 'refused';
}
