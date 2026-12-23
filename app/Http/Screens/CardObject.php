<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Data\JournalData;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Data\ChildCardBadgeData;

/**
 * A floating card of a page: its values are declared as on a page, each with its resolver, and read once the card opens.
 * What its button shows is read with the page.
 */
abstract class CardObject extends JournalData
{
    /**
     * The name of the prop that holds what each card of a page holds, by the key of the card.
     */
    public const string CONTENTS = 'cardContents';

    /**
     * The name of one value of the card among the props of the page, for an action that reads it again.
     */
    final public static function valueName(string $value): string
    {
        $key = ChildPlace::of(static::class)->key;

        return self::CONTENTS.".{$key}.{$value}";
    }

    /**
     * The number and the mark on the card's button.
     */
    public function badge(): ChildCardBadgeData
    {
        return new ChildCardBadgeData();
    }

    /**
     * The event groups that change the number or the mark.
     *
     * @return list<class-string<BusMessage>>
     */
    public function badgeSignals(): array
    {
        return [];
    }
}
