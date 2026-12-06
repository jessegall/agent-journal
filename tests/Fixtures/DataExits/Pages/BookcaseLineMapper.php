<?php

declare(strict_types=1);

namespace Tests\Fixtures\DataExits\Pages;

use Illuminate\Http\JsonResponse;
use Tests\Fixtures\DataExits\Data\BookcaseLine;

/**
 * Answers the bookcase's labels as JSON, each mapped through a first-class callable.
 */
final readonly class BookcaseLineMapper
{
    /**
     * @param  list<string>  $labels
     */
    public function linesOf(array $labels): JsonResponse
    {
        return new JsonResponse(array_map(BookcaseLine::of(...), $labels));
    }
}
