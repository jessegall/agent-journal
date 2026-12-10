<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\ChildPages\ChildPageRegistry;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\ChildPages\Data\ChildPageTabData;
use App\Http\Pages\PageDataResolver;
use Domain\Documents\Http\Pages\Documents\Data\RecordHeaderData;

/**
 * The header of a record's page, without its text; each type of record names its own record and its tabs.
 *
 * @extends PageDataResolver<RecordHeaderData>
 */
abstract class RecordHeaderDataResolver extends PageDataResolver
{
    public function __construct(private readonly ChildPageRegistry $children) {}

    /**
     * The tabs of the layout, each at the address of the record by its number under the route parameter.
     *
     * @param  class-string<ChildPageProvider>  $layout
     * @return list<ChildPageTabData>
     */
    protected function tabsOf(string $layout, string $parameter, int $number): array
    {
        return $this->children->tabsOf($layout, [$parameter => $number], (string) $number);
    }
}
