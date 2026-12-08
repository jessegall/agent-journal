<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Shell\Enums\RequestStatus;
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
