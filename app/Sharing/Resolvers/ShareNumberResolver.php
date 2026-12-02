<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Http\Pages\Resolver;

/**
 * The share's number.
 *
 * @extends Resolver<int>
 */
final class ShareNumberResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): int
    {
        return $this->share->resolve()->number;
    }
}
