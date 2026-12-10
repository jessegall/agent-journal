<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuData;

/**
 * The context menu read for one record: its groups of the items the viewer may use there.
 *
 * @deprecated
 */
#[TypeScript]
final class RecordMenuReplyData extends Data
{
    public function __construct(public readonly LayoutMenuData $menu) {}
}
