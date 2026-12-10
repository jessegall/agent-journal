<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\UnknownKey;

use App\Http\Pages\PageObject;
use Inertia\DeferProp;

/**
 * A page that sends one deferred prop.
 */
final class MysteryPage extends PageObject
{
    public DeferProp|string $knownList;

    /**
     * The page under the fixture's pages.
     */
    public function component(): string
    {
        return 'mystery/Index';
    }
}
