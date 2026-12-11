<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\DottedObject;

/**
 * Builds the whole layout: filters, forms and pager with the items.
 */
final class ListLayoutResolver
{
    public function resolve(): ListLayoutData
    {
        return new ListLayoutData(['item'], ['open'], ['new']);
    }
}
