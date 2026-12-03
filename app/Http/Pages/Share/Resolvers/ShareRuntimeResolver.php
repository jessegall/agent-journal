<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Data\ShareRuntimeData;
use App\Http\Pages\Resolvers\ShareResolver;

/**
 * How the share's tunnel runs.
 *
 * @extends Resolver<ShareRuntimeData>
 */
final class ShareRuntimeResolver extends Resolver
{
    public function __construct(private readonly ShareResolver $share) {}

    public function resolve(): ShareRuntimeData
    {
        return ShareRuntimeData::fromShare($this->share->resolve());
    }
}
