<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Engine\Presence\Events\PresenceEvent;
use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Data\ChildCardBadgeData;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;

/**
 * A floating card of the board with a number on its button.
 */
#[ChildCard('guests', 'board.guests', 'guests', Icon::Agents, 1)]
final class BoardGuestsCard extends BoardCard
{
    /**
     * How many guests there are.
     */
    public int $count = 2;

    /**
     * Who may be invited, read once a user asks for them.
     *
     * @var OptionalProp|list<string>
     */
    #[Computed]
    public OptionalProp|array $invitable;

    /**
     * Fills in who may be invited.
     */
    public function __construct()
    {
        $this->invitable = new OptionalProp(static fn (): array => ['Ada']);
    }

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
