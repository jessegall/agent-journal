<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Shell\Enums\RequestStatus;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<RequestStatus|null>
 */
#[Scoped]
final class ShellRequestStatusResolver extends Resolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): RequestStatus|null
    {
        return $this->request->status();
    }
}
