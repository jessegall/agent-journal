<?php

declare(strict_types=1);

namespace App\Http\Palette;

use App\Actors\Contracts\CurrentActor;
use App\Http\Palette\Data\PaletteSourcesData;
use App\Http\Palette\Data\SearchSourcesInput;
use App\Search\Contracts\SearchSourceCatalogue as SearchSourceCatalogueContract;
use App\Search\Dtos\SearchReader;
use App\Search\Enums\SearchSurface;

/**
 * A page of the sources the palette's scope picker offers the viewer, which works before two characters are typed.
 *
 * @deprecated
 */
final readonly class PaletteSourcePage
{
    public function __construct(private SearchSourceCatalogueContract $eligibility, private CurrentActor $actors) {}

    public function __invoke(SearchSourcesInput $input): PaletteSourcesData
    {
        $reader = new SearchReader($this->actors->actor(), SearchSurface::Palette);
        $page = $this->eligibility->discover($reader, trim($input->prefix), after: $input->after);

        return PaletteSourcesData::from([
            'prefix' => $page->prefix,
            'sources' => $page->sources,
            'nextAfter' => $page->nextAfter,
        ]);
    }
}
