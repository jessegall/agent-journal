<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How bringing the files of some messages over a link went.
 */
enum FileCarriage
{
    use ComparesSelf;

    /**
     * Every file that can cross did.
     */
    case Done;

    /**
     * It took long enough for one time; the rest goes the next.
     */
    case Paused;

    /**
     * At least one file did not cross, and is tried again.
     */
    case Failed;
}
