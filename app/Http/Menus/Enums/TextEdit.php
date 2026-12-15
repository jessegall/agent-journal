<?php

declare(strict_types=1);

namespace App\Http\Menus\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a menu item does with the text of a field or a selection: cut, copy, paste or select all of it.
 */
#[TypeScript]
enum TextEdit: string
{
    use ComparesSelf;

    case Cut = 'cut';
    case Copy = 'copy';
    case Paste = 'paste';
    case SelectAll = 'select-all';

    /**
     * What the menu item that does it is called.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cut => __('core.http.menus.text_menu.cut'),
            self::Copy => __('core.http.menus.text_menu.copy'),
            self::Paste => __('core.http.menus.text_menu.paste'),
            self::SelectAll => __('core.http.menus.text_menu.select_all'),
        };
    }
}
