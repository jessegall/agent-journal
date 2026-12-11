<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use App\Deprecated\Records\Contracts\CountQuery;

final readonly class CountedCollection implements CountQuery
{
    public function __construct(private ReaderCallCounter $calls) {}

    public function count(): int
    {
        $this->calls->readers[] = 'count';

        return 4;
    }
}
