<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePaths;

use App\Http\Screens\Attributes\Route;

/**
 * One shelf beside the list.
 */
#[Route('/shelves/{shelf}', 'shelves.show')]
final class ShelfShowPage extends ShelvesPageLayout {}
