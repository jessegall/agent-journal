<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Http\Navigation\Contracts\NavigationChildren;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;

final class NavigationChildProvider implements NavigationChildren
{
    public function children(): array
    {
        return [NavigationItem::link('record-1', 'Top record', 'client-declaration.record', values: ['record' => '7'])];
    }
}
