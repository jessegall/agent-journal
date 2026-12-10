<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Share\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Pages\Resolvers\ShareDataResolver;
use App\Deprecated\Sharing\Data\ShareRuntimeData;
use Illuminate\Container\Attributes\Scoped;

/**
 * How the share's tunnel runs.
 *
 * @extends PageDataResolver<ShareRuntimeData>
 */
#[Scoped]
final class ShareRuntimeDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShareDataResolver $share) {}

    protected function resolveValue(): ShareRuntimeData
    {
        return ShareRuntimeData::fromShare($this->share->resolve());
    }
}
