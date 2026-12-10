<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ChildPages\Contracts;

use App\Deprecated\Http\Pages\ListPage\Data\PageActionData;

/**
 * @deprecated
 */
interface PageActionSource
{
    /** @return list<PageActionData> */
    public function actionsFor(string $targetId): array;
}
