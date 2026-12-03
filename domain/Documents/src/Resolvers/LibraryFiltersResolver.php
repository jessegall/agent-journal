<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Data\DocumentFilters;
use Domain\Documents\Http\Requests\ListRecordsRequest;

/**
 * The library's filters the Documents page was asked with.
 *
 * @extends Resolver<DocumentFilters>
 */
final class LibraryFiltersResolver extends Resolver
{
    public function __construct(private readonly ListRecordsRequest $request) {}

    public function resolve(): DocumentFilters
    {
        return $this->request->filters();
    }
}
