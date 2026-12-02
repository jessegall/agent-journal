<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf;

use App\Http\Navigation\Contracts\NavigationChildren;
use App\Http\Navigation\Declarations\NavigationItem;

final readonly class ShelfChildren implements NavigationChildren
{
    public function __construct(private ReaderCalls $calls) {}

    public function children(): array
    {
        $this->calls->readers[] = 'children';

        return [NavigationItem::link('secret-shelf', 'Secret shelf', 'shelf.shelf', values: ['shelf' => '9'])];
    }
}
