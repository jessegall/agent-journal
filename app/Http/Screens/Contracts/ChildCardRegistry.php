<?php

declare(strict_types=1);

namespace App\Http\Screens\Contracts;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Screens\CardObject;
use App\Http\Screens\Data\ChildCardBadgeData;
use App\Http\Screens\Data\ChildCardData;
use Inertia\OptionalProp;

/**
 * The floating cards the domains that run list, by the page they open over.
 */
interface ChildCardRegistry
{
    /**
     * The cards of the page, by their position and then their key, for the page's route values.
     *
     * @param  class-string<CardObject>  $parent
     * @param  array<string, string>  $parameters
     * @param  Option<string>  $openKey  the key of the card the address names
     * @return list<ChildCardData>
     */
    public function cardsOf(string $parent, array $parameters, Option $openKey = new None()): array;

    /**
     * What the button of each card shows, by the key of the card.
     *
     * @param  class-string<CardObject>  $parent
     * @return array<string, ChildCardBadgeData>
     */
    public function badgesOf(string $parent): array;

    /**
     * The event groups that change what a button shows.
     *
     * @param  class-string<CardObject>  $parent
     * @return list<class-string<BusMessage>>
     */
    public function badgeSignalsOf(string $parent): array;

    /**
     * What each card holds, by its key: only of the cards a request names, as each is read once it opens.
     *
     * @param  class-string<CardObject>  $parent
     * @return OptionalProp
     */
    public function contentsOf(string $parent): OptionalProp;
}
