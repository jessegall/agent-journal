<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Data\CreationFormData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Enums\SpotlightType;

/**
 * A line of the Spotlight that is there before anybody searches: a page, a setting or an action, with the other words
 * that find it.
 */
final class SpotlightItemData extends JournalData
{
    /**
     * @param  SpotlightType  $type
     * @param  string  $place  the word at the right of the line: what it is, or where a setting stands
     * @param  MenuItemData  $item  what the line shows and does; one with items of its own asks which of them
     * @param  list<string>  $words  other words that find the line, such as “memory” for Resources
     * @param  bool  $takesWords  whether the typed words that found nothing can start what the line makes
     * @param  Option<CreationFormData>  $form  the form the action opens, when no page holds it
     */
    public function __construct(
        public readonly SpotlightType $type,
        public readonly string $place,
        public readonly MenuItemData $item,
        public readonly array $words,
        public readonly bool $takesWords = false,
        public readonly Option $form = new None(),
    ) {}

    /**
     * The line that does what the item does, found by its label and these words.
     *
     * @param  SpotlightType  $type
     * @param  MenuItemData  $item
     * @param  list<string>  $words
     * @return self
     */
    public static function of(SpotlightType $type, MenuItemData $item, array $words = []): self
    {
        return self::from([
            'type' => $type,
            'place' => $type->label(),
            'item' => $item,
            'words' => $words,
        ]);
    }

    /**
     * The line that makes something new from the words that found nothing.
     */
    public static function making(MenuItemData $item): self
    {
        return clone (self::of(SpotlightType::Action, $item), ['takesWords' => true]);
    }

    /**
     * The same line with other words at its right.
     */
    public function placedIn(string $place): self
    {
        return clone ($this, ['place' => $place]);
    }

    /**
     * The same line with another item.
     */
    public function withItem(MenuItemData $item): self
    {
        return clone ($this, ['item' => $item]);
    }

    /**
     * The same line with the form its action opens.
     */
    public function withForm(CreationFormData $form): self
    {
        return clone ($this, ['form' => new Some($form)]);
    }
}
