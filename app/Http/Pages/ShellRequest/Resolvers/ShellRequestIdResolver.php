<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<string>
 */
#[Scoped]
final class ShellRequestIdResolver extends Resolver
{
    public function __construct(private readonly ShellRequestRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->requestId();
    }
}
