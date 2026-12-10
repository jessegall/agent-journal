<?php

declare(strict_types=1);

namespace App\Deprecated\Resolvers\Dtos\Support;

use App\Deprecated\Sharing\Support\ShareListSelection;

/**
 * The shares a caller asks for, by the list filters it set.
 *
 * @deprecated
 */
final readonly class ShareFilterSelection
{
    public function __construct(public ShareListSelection $filters) {}
}
