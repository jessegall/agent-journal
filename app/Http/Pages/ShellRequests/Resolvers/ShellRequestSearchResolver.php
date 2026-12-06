<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<string|null>
 */
#[Scoped]
final class ShellRequestSearchResolver extends Resolver
{
    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): string|null
    {
        return $this->request->search();
    }
}
