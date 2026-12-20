<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Http\Menus\Actions;

use App\Http\Menus\Actions\MenuActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Turns the name in the card of the account into a field.
 */
#[TypeScript]
final class RenameAccountMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'agents.rename-account';
}
