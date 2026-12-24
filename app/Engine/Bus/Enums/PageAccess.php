<?php

declare(strict_types=1);

namespace App\Engine\Bus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Who may run a command from a page.
 */
enum PageAccess
{
    use ComparesSelf;

    // Who the policies the command names, or the guard of its domain, let use its records; nobody when it has neither.
    case Records;

    // Every signed-in user, for work all users of the journal share.
    case Everyone;

    // The owners of the journal, for what holds for the whole journal.
    case Owners;
}
