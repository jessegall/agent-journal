<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePaths;

use App\Http\AppContext\BreadcrumbData;
use App\Http\Pages\PageObject;
use App\Http\Screens\Attributes\Route;
use Override;

/**
 * A page below the list that names its path.
 */
#[Route('/shelves/history', 'shelves.history')]
final class ShelfHistoryPage extends PageObject
{
    #[Override]
    public function component(): string
    {
        return 'shelves/Index';
    }

    #[Override]
    protected function stepsAbove(): array
    {
        return [BreadcrumbData::to('Shelves', '/shelves')];
    }
}
