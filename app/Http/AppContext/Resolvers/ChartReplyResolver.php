<?php

declare(strict_types=1);

namespace App\Http\AppContext\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Http\Charts\ChartNumbersReader;
use App\Http\Charts\ChartReplyData;
use App\Http\Pages\Contracts\PageResolver;
use Illuminate\Http\Request;
use Override;

/**
 * The numbers of the chart lines a page sends in chartSources.
 *
 * @implements PageResolver<ChartReplyData>
 */
final readonly class ChartReplyResolver implements PageResolver
{
    public const string SOURCES = 'chartSources';

    public function __construct(
        private Request $request,
        private ChartNumbersReader $numbers,
        private CurrentActor $current,
    ) {}

    /**
     * The numbers of each line asked for.
     */
    #[Override]
    public function resolve(): ChartReplyData
    {
        $sources = array_values(array_filter($this->request->array(self::SOURCES), is_string(...)));

        return new ChartReplyData($this->numbers->read($sources, $this->current->actor()));
    }
}
