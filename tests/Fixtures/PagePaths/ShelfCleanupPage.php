<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePaths;

use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Override;

/**
 * A page below the list that forgets its path.
 */
#[Route('/shelves/cleanup', 'shelves.cleanup')]
final class ShelfCleanupPage extends PageObject
{
    #[Override]
    public function component(): string
    {
        return 'shelves/Index';
    }
}
