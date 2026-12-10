<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\DottedObject;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Inertia\OptionalProp;

/**
 * A page whose layout is built whole when it is asked for.
 */
final class LayoutItemsPage extends PageObject
{
    #[DataResolver(LayoutResolver::class)]
    public OptionalProp|string $layout;

    /**
     * The page under the fixture's pages.
     */
    public function component(): string
    {
        return 'lists/LayoutItems';
    }
}
