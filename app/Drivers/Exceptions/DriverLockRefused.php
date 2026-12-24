<?php

declare(strict_types=1);

namespace App\Drivers\Exceptions;

use RuntimeException;

/**
 * Thrown when no lock can be made of a release of a driver, so the journal stays on the release it has.
 */
final class DriverLockRefused extends RuntimeException
{
    /**
     * Fails for a release that installs more than the driver itself.
     */
    public static function moreThanTheDriver(string $package, string $dependency): self
    {
        return new self("{$package} now installs {$dependency} too, which the journal does not check.");
    }

    /**
     * Fails for a package without a digest to check its file by, or whose file lies outside the registry.
     */
    public static function uncheckable(string $package): self
    {
        return new self("The registry gives no file and digest of {$package} that the journal can check.");
    }

    /**
     * Fails for a release that was built but does not start.
     */
    public static function doesNotRun(string $package, string $version): self
    {
        return new self("{$package} {$version} does not run in its image.");
    }
}
