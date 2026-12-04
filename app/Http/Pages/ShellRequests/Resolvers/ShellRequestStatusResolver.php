<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Shell\Enums\RequestStatus;

/**
 * @extends Resolver<RequestStatus|null>
 */
final class ShellRequestStatusResolver extends Resolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    public function resolve(): RequestStatus|null
    {
        return $this->request->status();
    }
}
