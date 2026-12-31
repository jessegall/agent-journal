<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\Menus\CodeBlockMenu;
use App\Http\Menus\Data\MenuData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One code block of a text in the language its opening line names, with the menu that copies it; its key names where the
 * text stands and its place in it.
 */
#[TypeScript]
final class CodeBlockData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $code
     * @param  MenuData  $menu
     * @param  Option<string>  $language
     * @param  Option<int>  $firstLine  the line of a file the code starts at; none for code that names none
     */
    public function __construct(
        public readonly string $key,
        public readonly string $code,
        public readonly MenuData $menu,
        public readonly Option $language = new None(),
        public readonly Option $firstLine = new None(),
    ) {}

    /**
     * The code block of the id, in the language its opening line names, with its menu.
     *
     * @param  string  $key
     * @param  string  $code
     * @param  Option<string>  $language
     * @param  Option<int>  $firstLine
     * @return self
     */
    public static function of(
        string $key,
        string $code,
        Option $language = new None(),
        Option $firstLine = new None(),
    ): self {
        return self::from([
            'key' => $key,
            'code' => $code,
            'language' => $language,
            'firstLine' => $firstLine,
            'menu' => CodeBlockMenu::forText($key, $code),
        ]);
    }
}
