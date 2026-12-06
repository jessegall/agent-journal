<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Resolvers\Sharing\ShareInstallationResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether sharing runs now.
 *
 * @extends PageDataResolver<bool>
 */
#[Scoped]
final class SharingRunningResolver extends PageDataResolver
{
    protected function resolveValue(): bool
    {
        return ShareInstallationResolver::hasLiveRun()->resolve();
    }
}
