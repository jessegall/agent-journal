<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Bookcase;

use App\Http\Navigation\Contracts\NavigationChildren;
use App\Http\Navigation\Declarations\NavigationItem;

final readonly class BookcaseChildren implements NavigationChildren
{
    public function __construct(private ReaderCallCounter $calls) {}

    public function children(): array
    {
        $this->calls->readers[] = 'children';

        return [NavigationItem::link('secret-bookcase', 'Secret bookcase', 'bookcase.bookcase', values: ['bookcase' => '9'])];
    }
}
