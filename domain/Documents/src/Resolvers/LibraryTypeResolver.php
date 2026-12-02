<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Enums\LibraryTypeFilter;
use Domain\Documents\Http\Requests\ListRecordsRequest;

/**
 * Which of documents and reports the library shows.
 *
 * @extends Resolver<LibraryTypeFilter>
 */
final class LibraryTypeResolver extends Resolver
{
    public function __construct(private readonly ListRecordsRequest $request) {}

    public function resolve(): LibraryTypeFilter
    {
        return $this->request->typeFilter();
    }
}
