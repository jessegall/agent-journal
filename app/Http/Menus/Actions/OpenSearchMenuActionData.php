<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that opens the search of every command, page and record.
 */
#[TypeScript]
final class OpenSearchMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'open-search';
}
