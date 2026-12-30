<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that chooses the theme of all code.
 */
#[TypeScript]
final class CodeThemeMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'code-theme';

    public function __construct(public readonly string $theme) {}
}
