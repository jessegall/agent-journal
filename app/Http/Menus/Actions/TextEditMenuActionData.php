<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use App\Http\Menus\Enums\TextEdit;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that cuts, copies, pastes or selects the text of the field or the selection its menu opened on.
 */
#[TypeScript]
final class TextEditMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'text-edit';

    public function __construct(public readonly TextEdit $edit) {}
}
