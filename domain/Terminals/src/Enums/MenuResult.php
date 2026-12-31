<?php

declare(strict_types=1);

namespace Domain\Terminals\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a terminal saw after it pressed the line the journal chose.
 */
enum MenuResult: string
{
    use ComparesSelf;

    case Gone = 'gone';
    case Stays = 'stays';
}
