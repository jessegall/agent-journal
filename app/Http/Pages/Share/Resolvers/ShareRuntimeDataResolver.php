<?php

declare(strict_types=1);

namespace App\Http\Pages\Share\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Pages\Resolvers\ShareDataResolver;
use App\Sharing\Data\ShareRuntimeData;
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
