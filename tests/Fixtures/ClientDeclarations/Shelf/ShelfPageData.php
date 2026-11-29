<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;

final class ShelfPageData extends Data
{
    /** @use Buildable<ShelfPageDataFields> */
    use Buildable;

    protected const string FIELDS = ShelfPageDataFields::class;

    /** @param list<string> $titles */
    public function __construct(
        public readonly array $titles,
    ) {}
}
