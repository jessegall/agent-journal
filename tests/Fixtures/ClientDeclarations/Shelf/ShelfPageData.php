<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf;

use App\Navigation\Contracts\PresentsLayout;
use App\Support\Layout\DeclaredLayoutData;
use Spatie\LaravelData\Data;
use Tests\Fixtures\ClientDeclarations\TextsLayout;

final class ShelfPageData extends Data implements PresentsLayout
{
    /** @use \App\Web\Creation\Buildable<ShelfPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = ShelfPageDataFields::class;

    /** @param list<string> $titles */
    public function __construct(
        public readonly array $titles,
    ) {}

    public function layout(): DeclaredLayoutData
    {
        return TextsLayout::of('shelf', $this->titles);
    }
}
