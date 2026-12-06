<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\PageSelection;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

/**
 * A fact of a module Web knows nothing about, which changes what users see.
 */
final readonly class PageSelectionChanged implements ClientUpdate
{
    use DefersUntilCommit;
}
