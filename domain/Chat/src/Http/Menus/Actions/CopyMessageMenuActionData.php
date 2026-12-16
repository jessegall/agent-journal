<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Copies the exact text of the message the menu is bound to.
 */
#[TypeScript]
final class CopyMessageMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.copy';
}
