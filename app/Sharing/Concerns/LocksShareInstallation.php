<?php

declare(strict_types=1);

namespace App\Sharing\Concerns;

use App\Resolvers\Sharing\ShareInstallationResolver;
use App\Sharing\Models\ShareInstallation;

/**
 * Locks the one share installation row, which keeps sharing's gateway writes in order, and makes it on first use.
 */
trait LocksShareInstallation
{
    private function lockedInstallation(): ShareInstallation
    {
        $existing = ShareInstallationResolver::option(ShareInstallation::INSTALLATION_ID)->locked()->resolve();

        return $existing->getOrCall(ShareInstallation::create(...));
    }
}
