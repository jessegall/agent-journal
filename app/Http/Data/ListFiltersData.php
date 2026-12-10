<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The address of a list page without a record chosen, and the filters it offers.
 */
#[TypeScript]
final class ListFiltersData extends Data
{
    /**
     * @param  list<PageLinkData>  $choices
     */
    public function __construct(
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
    ) {}

    /**
     * A list that offers no filters.
     */
    public static function unfiltered(string $listHref): self
    {
        return new self($listHref, []);
    }
}
