<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Engine\Presence\Events\PresenceEvent;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Data\ChildCardBadgeData;
use Override;

/**
 * A floating card of the board with a number on its button.
 */
#[ChildCard('guests', 'board.guests', 'guests', Icon::Agents, 1)]
final class BoardGuestsCard extends BoardCard
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return new ChildCardBadgeData(count: 2);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function badgeSignals(): array
    {
        return [PresenceEvent::class];
    }
}
