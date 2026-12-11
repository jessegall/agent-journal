<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Http\Navigation\Declarations\NavigationItem;

/**
 * What ListedChildren lists, set by a test between reads.
 */
final class ListedNavigation
{
    /**
     * @var list<NavigationItem>
     */
    public array $children = [];
}
