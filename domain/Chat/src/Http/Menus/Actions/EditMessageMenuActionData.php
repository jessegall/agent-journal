<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Puts the message the menu is bound to back in the composer, to change it.
 */
#[TypeScript]
final class EditMessageMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'chat.edit';
}
