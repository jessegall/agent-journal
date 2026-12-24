<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Why a question over a link got no answer.
 */
enum ExchangeFailure
{
    use ComparesSelf;

    /**
     * The other journal closed the link.
     */
    case Ended;

    /**
     * It is off, busy or updating, or the key opened nothing there: it may answer later.
     */
    case NotReached;
}
