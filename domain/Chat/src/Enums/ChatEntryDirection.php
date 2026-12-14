<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Which way a page of a chat lies from a position, or around it.
 */
enum ChatEntryDirection: string
{
    use ComparesSelf;
    case Older = 'older';
    case Newer = 'newer';
    case Around = 'around';
}
