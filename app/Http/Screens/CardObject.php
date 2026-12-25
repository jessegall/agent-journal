<?php

declare(strict_types=1);

namespace App\Http\Screens;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Screens\Attributes\ChildPlace;
use App\Http\Screens\Data\ChildCardBadgeData;
use Inertia\OptionalProp;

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
     * The name of the whole card among the props of the page.
     */
    final public static function contentName(): string
    {
        return self::CONTENTS.'.'.ChildPlace::of(static::class)->key;
    }

    /**
     * The name of one value of the card among the props of the page, for an action that reads it again.
     */
    final public static function valueName(string $value): string
    {
        return self::contentName().".{$value}";
    }

    /**
     * The card when a reload asks for it: the values the reload names, or for the whole card each value but those that
     * are read on request.
     *
     * @param  list<string>  $names  the names of the props the reload asks for
     * @return Option<static>
     */
    final public static function namedIn(array $names): Option
    {
        if (array_intersect([self::CONTENTS, self::contentName()], $names) !== []) {
            $card = static::from();

            return new Some($card->except(...$card->namesReadOnRequest()));
        }

        $values = [];

        foreach ($names as $name) {
            if (str_starts_with($name, self::contentName().'.')) {
                $values[] = substr($name, strlen(self::contentName().'.'));
            }
        }

        return Option::when($values !== [], static fn (): static => static::from()->only(...$values));
    }

    /**
     * The names of the values that only a reload that names them reads.
     *
     * @return list<string>
     */
    private function namesReadOnRequest(): array
    {
        $onRequest = array_filter(
            get_object_vars($this),
            static fn (mixed $value): bool => $value instanceof OptionalProp,
        );

        return array_keys($onRequest);
    }

    /**
     * The number and the mark on the card's button.
     */
    public function badge(): ChildCardBadgeData
    {
        return new ChildCardBadgeData();
    }

    /**
     * The event groups that change the number or the mark. Every request to the page reads them, so they come from the
     * class: a card is only made when something of it is shown.
     *
     * @return list<class-string<BusMessage>>
     */
    public static function badgeSignals(): array
    {
        return [];
    }
}
