<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Sharing\Enums\ShareStatus;

/**
 * Where the share stands.
 *
 * @extends Resolver<ShareStatus>
 */
final class ShareStatusResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): ShareStatus
    {
        return $this->share->resolve()->status;
    }
}
