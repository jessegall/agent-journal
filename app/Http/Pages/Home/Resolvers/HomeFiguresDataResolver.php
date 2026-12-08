<?php

declare(strict_types=1);

namespace App\Http\Pages\Home\Resolvers;

use App\Http\Home\HomeSourceList;
use App\Http\Pages\Home\Contracts\HomeSource;
use App\Http\Pages\Home\Data\HomeFigureData;
use App\Http\Pages\PageDataResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * This week's numbers across the journal, at most four, in the order the sources give them.
 *
 * @extends PageDataResolver<list<HomeFigureData>>
 */
#[Scoped]
final class HomeFiguresDataResolver extends PageDataResolver
{
    public const int FIGURES_SHOWN_LIMIT = 4;

    public function __construct(private readonly HomeSourceList $sources) {}

    protected function resolveValue(): array
    {
        $sourceFigures = array_map($this->figuresOf(...), $this->sources->all());
        $figures = array_merge(...$sourceFigures);

        return array_slice($figures, 0, self::FIGURES_SHOWN_LIMIT);
    }

    /**
     * @return list<HomeFigureData>
     */
    private function figuresOf(HomeSource $source): array
    {
        return $source->figures();
    }
}
