<?php

declare(strict_types=1);

namespace App\Http\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where a floating card of a page opens: under its button, in a window that stays while the viewer works beside it, or as
 * a tab of the panel beside the page.
 */
#[TypeScript]
enum CardPlace: string
{
    use ComparesSelf;

    case Button = 'button';
    case Window = 'window';
    case Tabs = 'tabs';
}
