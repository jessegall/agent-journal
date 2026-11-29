<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Navigation\Contracts\PresentsLayout;
use App\Support\Layout\DeclaredLayoutData;
use Spatie\LaravelData\Data;
use Tests\Fixtures\ClientDeclarations\TextsLayout;

final class BookPageData extends Data implements PresentsLayout
{
    /** @use \App\Web\Creation\Buildable<BookPageDataFields> */
    use \App\Web\Creation\Buildable;

    protected const string FIELDS = BookPageDataFields::class;

    /** @param list<string> $titles */
    public function __construct(
        public readonly array $titles,
    ) {}

    public function layout(): DeclaredLayoutData
    {
        return TextsLayout::of('book', $this->titles);
    }
}
