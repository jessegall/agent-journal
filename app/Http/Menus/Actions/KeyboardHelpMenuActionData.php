<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that opens the list of keyboard shortcuts.
 */
#[TypeScript]
final class KeyboardHelpMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'keyboard-help';
}
