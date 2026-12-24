<?php

declare(strict_types=1);

namespace App\Engine\Bus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a user is once a command of a page is done.
 */
enum PageOutcome
{
    use ComparesSelf;

    // On the page they were on.
    case SamePage;

    // On the page of the record the command made, with what that record says of a new one.
    case NewRecord;

    // On the page of the record the command changed.
    case Record;

    // On the list, as the record of the page they were on is gone from it.
    case List;
}
