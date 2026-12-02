<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Models\Sharing\ShareInstallation;
use App\Resolvers\Resolver;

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
