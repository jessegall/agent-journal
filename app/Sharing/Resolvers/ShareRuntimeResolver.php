<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Resources\ShareRuntimeData;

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
