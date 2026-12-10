<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use App\Deprecated\Http\Navigation\Contracts\NavigationChildren;
use App\Deprecated\Http\Navigation\Declarations\NavigationItem;

final readonly class PageNavigationChildren implements NavigationChildren
{
    public function __construct(private ReaderCallCounter $calls) {}

    public function children(): array
    {
        $this->calls->readers[] = 'children';

        return [NavigationItem::link('restricted-record', 'Restricted record', 'page-selection.show', values: ['record' => '9'])];
    }
}
