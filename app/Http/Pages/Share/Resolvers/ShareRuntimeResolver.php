<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareResolver;
use App\Sharing\Data\ShareRuntimeData;
use Illuminate\Container\Attributes\Scoped;

/**
 * How the share's tunnel runs.
 *
 * @extends PageDataResolver<ShareRuntimeData>
 */
#[Scoped]
final class ShareRuntimeResolver extends PageDataResolver
{
    public function __construct(private readonly ShareResolver $share) {}

    protected function resolveValue(): ShareRuntimeData
    {
        return ShareRuntimeData::fromShare($this->share->resolve());
    }
}
