<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that opens a web address in a new tab.
 */
#[TypeScript]
final class OpenAddressMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'open-address';

    public function __construct(public readonly string $url) {}
}
