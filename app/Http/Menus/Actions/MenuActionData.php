<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a menu item does, named by its type so the page runs it the right way.
 */
#[TypeScript]
abstract class MenuActionData extends JournalData
{
    /**
     * The typename.
     */
    public const string TYPENAME = '';

    /**
     * The name of the kind of action, such as page or copy-text.
     */
    #[Computed]
    public string $type {
        get => static::TYPENAME;
    }
}
