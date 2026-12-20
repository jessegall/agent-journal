<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\Route;

/**
 * The page the child pages stand beside, which is also its own first tab.
 */
#[Route('/shelves/{shelf}', 'shelves.show')]
#[ChildScreen('contents', 'shelves.show', 'contents', Icon::Book, 0)]
final class ShelfShowPage extends ShelfPageLayout {}
