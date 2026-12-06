<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Models\ShareInstallation;
use Illuminate\Container\Attributes\Scoped;

/**
 * Whether sharing runs now.
 *
 * @extends Resolver<bool>
 */
#[Scoped]
final class SharingRunningResolver extends Resolver
{
    protected function resolveValue(): bool
    {
        return ShareInstallation::hasLiveRun();
    }
}
