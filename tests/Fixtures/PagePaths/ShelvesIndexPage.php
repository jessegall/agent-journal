<?php

declare(strict_types=1);

namespace Tests\Fixtures\PagePaths;

use App\Http\Screens\Attributes\Route;

/**
 * Every shelf.
 */
#[Route('/shelves', 'shelves.index')]
final class ShelvesIndexPage extends ShelvesPageLayout {}
