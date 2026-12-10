<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Gateways\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Resolvers\Sharing\LiveShareRunResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether sharing runs now.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SharingRunningDataResolver extends PageDataResolver
{
    protected function resolveValue(): bool
    {
        return LiveShareRunResolver::now()->resolve();
    }
}
