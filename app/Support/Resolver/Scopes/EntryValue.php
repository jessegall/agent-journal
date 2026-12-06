<?php

declare(strict_types=1);

namespace App\Support\Resolver\Scopes;

use App\Support\Resolver\Scopes\Contracts\ScopeSource;

/**
 * A value of the running entry, named by its path, such as command.projectId, event.version or route.agent.
 */
final readonly class EntryValue implements ScopeSource
{
    public function __construct(public string $path) {}
}
