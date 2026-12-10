<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers\Search;

use App\Deprecated\Http\Palette\PaletteSearch;
use App\Deprecated\Http\Requests\Search\PaletteSearchRequest;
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
