<?php

declare(strict_types=1);

namespace App\Http\Controllers\Search;

use App\Http\Palette\PaletteSearch;
use App\Http\Requests\Search\PaletteSearchRequest;
use Illuminate\Http\JsonResponse;

/**
 * The keyboard palette's search hits, read from every page the palette opens on.
 *
 * @deprecated
 */
final readonly class SearchHitsController
{
    public function __invoke(PaletteSearchRequest $request, PaletteSearch $search): JsonResponse
    {
        return new JsonResponse($search($request->toData()));
    }
}
