<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Menus\CodeBlockMenu;
use App\Http\Menus\Data\MenuData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One code block of a text in the language its opening line names, blank for none, with the menu that copies it; its
 * key names where the text stands and its place in it.
 */
#[TypeScript]
final class CodeBlockData extends JournalData
{
    public function __construct(
        public readonly string $key,
        public readonly string $code,
        public readonly MenuData $menu,
        public readonly string $language = '',
    ) {}

    /**
     * The code block of the id, in the language its opening line names, with its menu.
     */
    public static function of(string $key, string $code, string $language = ''): self
    {
        return self::from([
            'key' => $key,
            'code' => $code,
            'language' => $language,
            'menu' => CodeBlockMenu::forText($key, $code),
        ]);
    }
}
