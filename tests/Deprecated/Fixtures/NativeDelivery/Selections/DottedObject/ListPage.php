<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\DottedObject;

use App\Http\Attributes\DataResolver;
use Inertia\OptionalProp;

/**
 * A list page whose items sit inside its whole layout, and beside it as a root of their own.
 */
final class ListPage
{
    public function __construct(
        #[DataResolver(ListLayoutResolver::class)]
        public readonly OptionalProp|ListLayoutData $layout,
        #[DataResolver(ListResultsResolver::class)]
        public readonly OptionalProp|ListResultsData $results,
    ) {}
}
