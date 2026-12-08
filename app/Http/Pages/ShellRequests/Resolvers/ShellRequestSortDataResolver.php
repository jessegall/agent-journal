<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Processes\Enums\RequestSort;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<RequestSort>
 */
#[Scoped]
final class ShellRequestSortDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): RequestSort
    {
        return $this->request->sort();
    }
}
