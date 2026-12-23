<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildCard;

/**
 * A floating card of the board, with the key visitors.
 */
#[ChildCard('visitors', 'board.visitors', 'visitors', Icon::Agents, 1)]
final class BoardVisitorsCard extends BoardCard {}
