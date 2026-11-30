<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeParts;

use App\Http\Components\Native\LayoutNativeData;

/**
 * Native parts named four ways: a registered part, a name nobody registers, a Home pane and a name that is no literal.
 */
final class NativePartNames
{
    /**
     * @return list<LayoutNativeData>
     */
    public function parts(string $chosen): array
    {
        return [
            LayoutNativeData::build()->component('fixture/KnownPart')->props([])->finish(),
            LayoutNativeData::build()->component('fixture/UnknownPart')->props([])->finish(),
            LayoutNativeData::build()->component('web/AskInboxPane')->props([])->finish(),
            LayoutNativeData::build()->component($chosen)->props([])->finish(),
        ];
    }
}
