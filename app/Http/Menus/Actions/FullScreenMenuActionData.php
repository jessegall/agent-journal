<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that turns the browser's full screen on, or off while it is on.
 */
#[TypeScript]
final class FullScreenMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'full-screen';
}
