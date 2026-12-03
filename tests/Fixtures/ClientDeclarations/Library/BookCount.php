<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Records\Contracts\CountQuery;

final class BookCount implements CountQuery
{
    public function count(): int
    {
        return 3;
    }
}
