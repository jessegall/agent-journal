<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use App\Deprecated\Records\Contracts\CountQuery;
use Tests\Deprecated\Support\Exceptions\SimulatedFailure;

final class BrokenCount implements CountQuery
{
    public function count(): int
    {
        throw SimulatedFailure::of('The count query failed.');
    }
}
