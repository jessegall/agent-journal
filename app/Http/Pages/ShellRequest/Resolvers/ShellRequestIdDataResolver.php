<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\ShellRequestRequest;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends PageDataResolver<string>
 */
#[Scoped]
final class ShellRequestIdDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShellRequestRequest $request) {}

    protected function resolveValue(): string
    {
        return $this->request->requestId();
    }
}
