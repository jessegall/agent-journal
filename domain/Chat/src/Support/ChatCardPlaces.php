<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Http\Enums\CardPlace;
use App\Http\Screens\Data\ChildCardData;
use Domain\Chat\Models\ChatCardPlacement;

/**
 * Puts the floating cards of a chat where their viewer opens them.
 */
final readonly class ChatCardPlaces
{
    /**
     * The cards, each at the place the viewer chose.
     *
     * @param  list<ChildCardData>  $cards
     * @param  Actor  $viewer
     * @return list<ChildCardData>
     */
    public static function placeAll(array $cards, Actor $viewer): array
    {
        $places = ChatCardPlacement::query()->forActor($viewer)->pluck('place', 'card_key');

        return array_map(
            static fn (ChildCardData $card): ChildCardData => $card->placedAt(
                $places->get($card->key, CardPlace::Button),
                route('chats.cards.place', $card->key),
            ),
            $cards,
        );
    }
}
