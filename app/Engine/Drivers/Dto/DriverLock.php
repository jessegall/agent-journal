<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Dto;

/**
 * The npm lock of one version of a driver: the two files npm installs it from, without fetching anything else.
 */
final readonly class DriverLock
{
    public function __construct(
        public string $package,
        public string $version,
        public string $packageJson,
        public string $packageLock,
    ) {}

    /**
     * The lock of the files, which name one package and its version.
     */
    public static function of(string $packageJson, string $packageLock): self
    {
        $dependencies = json_decode($packageJson, true, flags: JSON_THROW_ON_ERROR)['dependencies'];
        $package = array_key_first($dependencies);

        return new self($package, $dependencies[$package], $packageJson, $packageLock);
    }

    /**
     * Whether it installs a later version than the other lock.
     */
    public function isNewerThan(self $lock): bool
    {
        return version_compare($this->version, $lock->version, '>');
    }
}
