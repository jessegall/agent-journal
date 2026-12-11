<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Records\Contracts\CountQuery;

final class NavigationItemCount implements CountQuery
{
    public function count(): int
    {
        return 3;
    }
}
