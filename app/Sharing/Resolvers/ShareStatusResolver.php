<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Resolvers\Resolver;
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
