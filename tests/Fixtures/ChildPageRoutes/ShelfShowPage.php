<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Http\Screens\Attributes\Route;

/**
 * The page the child pages stand beside.
 */
#[Route('/shelves/{shelf}', 'shelves.show')]
final class ShelfShowPage extends ShelfPageLayout {}
