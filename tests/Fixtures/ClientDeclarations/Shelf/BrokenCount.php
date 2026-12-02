<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Shelf;

use App\Records\Contracts\CountLookup;
use Tests\Support\Exceptions\SimulatedFailure;

final class BrokenCount implements CountLookup
{
    public function count(): int
    {
        throw SimulatedFailure::of('The count query failed.');
    }
}
