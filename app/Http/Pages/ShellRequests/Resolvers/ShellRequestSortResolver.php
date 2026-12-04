<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Processes\Enums\RequestSort;

/**
 * @extends Resolver<RequestSort>
 */
final class ShellRequestSortResolver extends Resolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    public function resolve(): RequestSort
    {
        return $this->request->sort();
    }
}
