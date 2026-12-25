<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that opens or folds every group of the list it stands in.
 */
#[TypeScript]
final class FoldGroupsMenuActionData extends MenuActionData
{
    public const string TYPENAME = 'fold-groups';

    public function __construct(public readonly bool $isOpen) {}
}
