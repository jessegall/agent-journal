<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestsRequest;

/**
 * @extends Resolver<string|null>
 */
final class ShellRequestSearchResolver extends Resolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    public function resolve(): string|null
    {
        return $this->request->search();
    }
}
