<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus;

use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Screens\Data\ChildCardData;

/**
 * The floating cards of a chat as the actions of a menu, each of which opens its card.
 */
final readonly class ChatCardActions
{
    /**
     * The group of a menu with an action for each card.
     *
     * @param  list<ChildCardData>  $cards
     * @return MenuGroupData
     */
    public static function groupOf(array $cards): MenuGroupData
    {
        return MenuGroupData::ofActions('cards', array_map(self::actionOf(...), $cards));
    }

    /**
     * The action that opens the card.
     */
    private static function actionOf(ChildCardData $card): PageActionData
    {
        return PageActionData::visit($card->label, $card->href)->withIcon($card->icon);
    }
}
