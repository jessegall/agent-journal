<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\ShellRequestsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<string|null>
 */
#[Scoped]
final class ShellRequestSearchDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): string|null
    {
        return $this->request->search();
    }
}
