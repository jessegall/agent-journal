<?php

declare(strict_types=1);

namespace App\Http\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Menus\Actions\TextEditMenuActionData;
use App\Http\Menus\Contracts\ContextMenu;
use App\Http\Menus\Contracts\LazyMenu;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Menus\Enums\TextEdit;
use Override;

/**
 * The menu of a text field or of selected text: cut, copy, paste and select all in a field, and copy for a selection.
 */
final readonly class TextMenu implements ContextMenu, LazyMenu
{
    /**
     * The key.
     */
    public const string KEY = 'text';

    /**
     * The subject of a field the text can be typed in.
     */
    public const string FIELD = 'field';

    /**
     * The subject of text selected outside a field.
     */
    public const string SELECTION = 'selection';

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return self::KEY;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function open(MenuRequest $request): Option
    {
        return match ($request->subject) {
            self::FIELD => new Some(self::menuOf(self::FIELD, TextEdit::cases())),
            self::SELECTION => new Some(self::menuOf(self::SELECTION, [TextEdit::Copy])),
            default => None::create(),
        };
    }

    /**
     * The menu of the subject with one item per edit.
     *
     * @param  string  $subject
     * @param  list<TextEdit>  $edits
     * @return MenuData
     */
    private static function menuOf(string $subject, array $edits): MenuData
    {
        $items = array_map(self::itemOf(...), $edits);

        return MenuData::forSubject(self::KEY, $subject, [MenuGroupData::items('clipboard', $items)]);
    }

    /**
     * The item that makes the edit.
     */
    private static function itemOf(TextEdit $edit): MenuItemData
    {
        $action = TextEditMenuActionData::from(['edit' => $edit]);
        $icon = Option::when($edit->is(TextEdit::Copy), Icon::Copy);

        return MenuItemData::action($edit->value, $edit->label(), $action, $icon);
    }
}
