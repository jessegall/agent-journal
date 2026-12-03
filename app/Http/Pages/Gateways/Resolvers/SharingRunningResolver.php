<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Models\ShareInstallation;

/**
 * Whether sharing runs now.
 *
 * @extends Resolver<bool>
 */
final class SharingRunningResolver extends Resolver
{
    public function resolve(): bool
    {
        return ShareInstallation::hasLiveRun();
    }
}
