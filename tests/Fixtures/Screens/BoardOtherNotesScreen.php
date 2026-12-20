<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;

/**
 * A child screen of the board, with the key notes.
 */
#[ChildScreen('notes', 'board.notes', 'notes', Icon::Book, 2)]
final class BoardOtherNotesScreen extends BoardPage {}
