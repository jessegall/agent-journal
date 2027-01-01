<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a look through a folder for a journal link key found.
 */
enum LinkKeyCheck: string
{
    use ComparesSelf;
    case Clean = 'clean';
    case Found = 'found';

    case Unfinished = 'unfinished';
}
