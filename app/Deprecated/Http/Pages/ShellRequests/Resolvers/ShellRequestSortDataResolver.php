<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\ShellRequestsRequest;
use App\Deprecated\Processes\Enums\RequestSort;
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
