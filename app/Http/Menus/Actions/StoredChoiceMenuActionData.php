<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that makes one choice the browser keeps under a name, such as the grid or the list of a gallery.
 */
#[TypeScript]
final class StoredChoiceMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'stored-choice';

    public function __construct(
        public readonly string $name,
        public readonly string $choice,
    ) {}
}
