<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Resolvers;

use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeNeedData;
use App\Http\Pages\Home\HomeSources;
use App\Http\Pages\Resolver;

/**
 * What needs the owner across the journal, at most five, in the order the sources give them.
 *
 * @extends Resolver<list<HomeNeedData>>
 */
final class HomeNeedsResolver extends Resolver
{
    public const int NEEDS_SHOWN_LIMIT = 5;

    public function __construct(private readonly HomeSources $sources) {}

    public function resolve(): array
    {
        $sourceNeeds = array_map($this->needsOf(...), $this->sources->all());
        $needs = array_merge(...$sourceNeeds);

        return array_slice($needs, 0, self::NEEDS_SHOWN_LIMIT);
    }

    /**
     * @return list<HomeNeedData>
     */
    private function needsOf(HomeSource $source): array
    {
        return $source->needs();
    }
}
