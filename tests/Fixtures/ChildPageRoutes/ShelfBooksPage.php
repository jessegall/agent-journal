<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\Route;

/**
 * A child page that writes its parent's address again.
 */
#[Route('/shelves/{shelf}/books', 'shelves.books')]
#[ChildScreen('books', 'shelves.books', 'books', Icon::Book, 1)]
final class ShelfBooksPage extends ShelfPageLayout {}
