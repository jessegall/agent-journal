<?php

declare(strict_types=1);

namespace App\Http\Pages\ChildPages\Contracts;

use App\Http\Pages\ListPage\Data\PageActionData;

interface PageActionSource
{
    /** @return list<PageActionData> */
    public function actionsFor(string $targetId): array;
}
