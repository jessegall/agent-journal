<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Http\Screens\Attributes\ParentPage;
use App\Http\Screens\CardObject;

/**
 * A layout for the floating cards of the board.
 */
#[ParentPage(BoardShowPage::class)]
abstract class BoardCard extends CardObject {}
