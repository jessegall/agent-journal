<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Web\Creation\Buildable;
use Spatie\LaravelData\Data;

final class BooksPageData extends Data
{
    /** @use Buildable<BooksPageDataFields> */
    use Buildable;

    protected const string FIELDS = BooksPageDataFields::class;

    /** @param list<string> $titles */
    public function __construct(
        public readonly array $titles,
    ) {}
}
