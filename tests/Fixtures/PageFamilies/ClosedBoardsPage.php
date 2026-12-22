<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageFamilies;

use App\Http\Attributes\Scoped;
use App\Http\Scopes\RouteValue;

/**
 * The list of boards narrowed to those of one user.
 */
#[Scoped(Board::class, 'ownedBy', new RouteValue('user'))]
final class ClosedBoardsPage extends BoardsLayout
{}
