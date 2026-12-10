<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageSelections\DottedObject;

use App\Http\Attributes\DataResolver;
use App\Http\Pages\PageObject;
use Inertia\OptionalProp;

/**
 * A page whose results are a prop of their own.
 */
final class ResultItemsPage extends PageObject
{
    #[DataResolver(ResultsResolver::class)]
    public OptionalProp|string $results;

    /**
     * The page under the fixture's pages.
     */
    public function component(): string
    {
        return 'lists/ResultItems';
    }
}
