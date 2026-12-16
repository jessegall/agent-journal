<?php

declare(strict_types=1);

namespace App\Http\Menus\Actions;

use App\Http\Data\PageActionData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A menu item that runs one of the page's actions: a visit, a post or a dialog.
 */
#[TypeScript]
final class PageMenuActionData extends MenuActionData
{
    /**
     * The typename.
     */
    public const string TYPENAME = 'page';

    public function __construct(public readonly PageActionData $page) {}
}
