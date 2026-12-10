<?php

declare(strict_types=1);

namespace Tests\Fixtures\AccessorReads;

/**
 * A class that reads a package's accessor by its camel case name, which is refused, and by its snake case name, which
 * passes.
 */
final readonly class PackageService
{
    public function shown(Package $package): string
    {
        return $package->trackingLabel.' '.$package->tracking_label;
    }
}
