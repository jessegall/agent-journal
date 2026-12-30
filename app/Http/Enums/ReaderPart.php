<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The parts of a record's page that domains add to, each a value of the page that changes by itself.
 */
enum ReaderPart
{
    use ComparesSelf;

    /**
     * Whose the record is and with whom it is shared.
     */
    case Owners;

    /**
     * What the domains add among its own fields and sections.
     */
    case Additions;

    /**
     * The comments over its text or below it.
     */
    case Comments;
}
