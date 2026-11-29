<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Navigation\Contracts\PresentsLayout;
use App\Support\Layout\DeclaredLayoutData;
use Spatie\LaravelData\Data;
use Tests\Fixtures\ClientDeclarations\TextsLayout;

final class BooksPageData extends Data implements PresentsLayout
{
    /** @use \App\Web\Creation\Buildable<BooksPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = BooksPageDataFields::class;

    /** @param list<string> $titles */
    public function __construct(
        public readonly array $titles,
    ) {}

    public function layout(): DeclaredLayoutData
    {
        return TextsLayout::of('books', $this->titles);
    }
}
