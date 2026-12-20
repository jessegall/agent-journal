<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePaths;

use App\Http\Pages\PageObject;
use Override;

/**
 * What the list of shelves and a shelf beside it share.
 */
abstract class ShelvesPageLayout extends PageObject
{
    #[Override]
    public function component(): string
    {
        return 'shelves/Index';
    }
}
