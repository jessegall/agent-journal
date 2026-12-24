<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\NpmPackage;
use App\Drivers\Exceptions\DriverLockRefused;
use App\Engine\Drivers\Dto\DriverLock;
use Illuminate\Http\Client\Factory;

/**
 * Finds the newest release of a driver in the npm registry, and makes the lock its image is built from: every file it
 * installs with the digest the registry has of it.
 */
final readonly class DriverReleaseFinder
{
    private const string REGISTRY = 'https://registry.npmjs.org';

    private const int SECONDS_LIMIT = 20;

    public function __construct(private Factory $http) {}

    /**
     * The newest release of the package.
     *
     * @throws DriverLockRefused
     */
    public function newest(string $package): NpmPackage
    {
        return $this->read($package, 'latest');
    }

    /**
     * The lock that installs the release under the name, with the packages it has for each machine.
     *
     * @throws DriverLockRefused when it installs anything beside those
     */
    public function lockOf(NpmPackage $release, string $name): DriverLock
    {
        foreach ($release->dependencies() as $dependency => $version) {
            throw DriverLockRefused::moreThanTheDriver($release->name, $dependency);
        }

        $wanted = [$release->name => $release->version];

        $packages = [
            '' => ['name' => $name, 'dependencies' => $wanted],
            "node_modules/{$release->name}" => $release->lockFields(),
        ];

        foreach ($release->machinePackages() as $folder => [$package, $version]) {
            $packages["node_modules/{$folder}"] = $this->machineFields($folder, $package, $version);
        }

        return new DriverLock(
            $release->name,
            $release->version,
            self::textOf(['name' => $name, 'private' => true, 'dependencies' => $wanted]),
            self::textOf(['name' => $name, 'lockfileVersion' => 3, 'requires' => true, 'packages' => $packages]),
        );
    }

    /**
     * What the lock keeps of a package for one machine, under the folder it is installed in.
     *
     * @param  string  $folder
     * @param  string  $package  the package it stands for, or nothing when that is the folder's name
     * @param  string  $version
     * @return array<string, mixed>
     */
    private function machineFields(string $folder, string $package, string $version): array
    {
        if ($package === '' || $package === $folder) {
            return [...$this->read($folder, $version)->lockFields(), 'optional' => true];
        }

        return ['name' => $package, ...$this->read($package, $version)->lockFields(), 'optional' => true];
    }

    /**
     * One version of a package, read from the registry.
     */
    private function read(string $package, string $version): NpmPackage
    {
        $answer = $this->http
            ->timeout(self::SECONDS_LIMIT)
            ->get(self::REGISTRY."/{$package}/{$version}")
            ->throw()
            ->json();

        return NpmPackage::fromAnswer($answer, self::REGISTRY);
    }

    /**
     * The values as a file of npm.
     *
     * @param  array<string, mixed>  $values
     */
    private static function textOf(array $values): string
    {
        return json_encode($values, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n";
    }
}
