<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;

/**
 * A child screen of the board, with the key tasks.
 */
#[ChildScreen('tasks', 'board.tasks', 'tasks', Icon::Book, 1)]
final class BoardTasksScreen extends BoardPage {}
