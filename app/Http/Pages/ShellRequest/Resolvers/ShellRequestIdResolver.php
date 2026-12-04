<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequest\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Processes\ShellRequestRequest;

/**
 * @extends Resolver<string>
 */
final class ShellRequestIdResolver extends Resolver
{
    public function __construct(private readonly ShellRequestRequest $request) {}

    public function resolve(): string
    {
        return $this->request->requestId();
    }
}
