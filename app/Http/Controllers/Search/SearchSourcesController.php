<?php

declare(strict_types=1);

namespace App\Http\Controllers\Search;

use App\Http\Palette\Data\SearchSourcesInput;
use App\Http\Palette\PaletteSourcePage;
use Illuminate\Http\JsonResponse;

/**
 * A page of the sources the palette's scope picker offers the viewer, read from every page the palette opens on.
 *
 * @deprecated
 */
final readonly class SearchSourcesController
{
    public function __invoke(SearchSourcesInput $input, PaletteSourcePage $sources): JsonResponse
    {
        return new JsonResponse($sources($input));
    }
}
