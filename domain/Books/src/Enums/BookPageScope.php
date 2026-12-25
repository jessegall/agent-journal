<?php

declare(strict_types=1);

namespace Domain\Books\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What an agent reads of a page.
 */
enum BookPageScope: string
{
    use ComparesSelf;

    case Whole = 'whole';

    case Revisions = 'revisions';
}
