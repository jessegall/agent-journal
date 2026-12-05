<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Bookcase;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A fact of a module Web knows nothing about, which changes what users see.
 */
final readonly class BookcaseMoved implements ClientUpdate
{
    use DefersUntilCommit;
}
