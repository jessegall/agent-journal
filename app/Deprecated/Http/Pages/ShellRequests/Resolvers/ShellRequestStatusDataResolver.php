<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\ShellRequestsRequest;
use App\Deprecated\Shell\Enums\RequestStatus;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<RequestStatus|null>
 */
#[Scoped]
final class ShellRequestStatusDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): RequestStatus|null
    {
        return $this->request->status();
    }
}
