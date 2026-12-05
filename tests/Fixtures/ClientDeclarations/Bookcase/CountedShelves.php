<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Bookcase;

use App\Records\Contracts\CountQuery;

final readonly class CountedShelves implements CountQuery
{
    public function __construct(private ReaderCalls $calls) {}

    public function count(): int
    {
        $this->calls->readers[] = 'count';

        return 4;
    }
}
