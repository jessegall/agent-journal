<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Home\Resolvers;

use App\Deprecated\Http\Home\HomeSourceList;
use App\Deprecated\Http\Pages\Home\Contracts\HomeSource;
use App\Deprecated\Http\Pages\Home\Data\HomeNeedData;
use App\Deprecated\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * What needs the owner across the journal, at most five, in the order the sources give them.
 *
 * @extends PageDataResolver<list<HomeNeedData>>
 */
#[Scoped]
final class HomeNeedsDataResolver extends PageDataResolver
{
    public const int NEEDS_SHOWN_LIMIT = 5;

    public function __construct(private readonly HomeSourceList $sources) {}

    protected function resolveValue(): array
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
