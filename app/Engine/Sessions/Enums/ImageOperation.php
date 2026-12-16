<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What a change does to a built image: reserve its tag before a build, publish it once inspected, hold or let go of it
 * for a use, retire it, or record that its tag is gone.
 */
enum ImageOperation: string
{
    use ComparesSelf;

    case Reserve = 'reserve';
    case Publish = 'publish';
    case Hold = 'hold';
    case Release = 'release';
    case Retire = 'retire';
    case StampRemoval = 'stamp_removal';
}
