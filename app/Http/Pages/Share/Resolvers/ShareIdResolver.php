<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;

/**
 * The id of the share the page's address names, which each of its tab addresses carries.
 *
 * @extends Resolver<string>
 */
final class ShareIdResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): string
    {
        return $this->share->resolve()->id;
    }
}
