<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that copies a text, such as a record's reference, to the clipboard.
 */
#[TypeScript]
final class CopyTextMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'copy-text';

    public function __construct(public readonly string $text) {}
}
