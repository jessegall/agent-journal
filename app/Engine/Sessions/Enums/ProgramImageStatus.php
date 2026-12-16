<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where a built image stands: reserved while it is built, published as the one image of its key, retired when another
 * won or it is no longer wanted, and removed once Docker no longer holds its tag.
 */
enum ProgramImageStatus: string
{
    use ComparesSelf;

    case Reserved = 'reserved';
    case Published = 'published';
    case Retired = 'retired';
    case Removed = 'removed';
}
