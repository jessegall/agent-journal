<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChildPageRoutes;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;

/**
 * A child page with its own part of the address alone.
 */
#[ChildScreen('notes', 'shelves.notes', 'notes', Icon::Book, 1)]
final class ShelfNotesPage extends ShelfPageLayout {}
