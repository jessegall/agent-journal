<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Records\Contracts\CountLookup;

final class BookCount implements CountLookup
{
    public function count(): int
    {
        return 3;
    }
}
