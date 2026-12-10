<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery\Selections\DottedObject;

use Spatie\LaravelData\Data;

/**
 * The whole list layout: its items with the filters, forms and pager built around them.
 */
final class ListLayoutData extends Data
{
    /**
     * @param  list<string>  $items
     * @param  list<string>  $filters
     * @param  list<string>  $forms
     */
    public function __construct(
        public readonly array $items,
        public readonly array $filters,
        public readonly array $forms,
    ) {}
}
