<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\LockedFile;
use App\Engine\Attributes\KeyedByName;
use App\Engine\Drivers\Accounts\Providers\AccountProvider;
use App\Engine\Drivers\DriverReleaseLog;
use App\Engine\Drivers\Dto\DriverLock;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads the locks an agent image is built from, for the platform of the machine Docker runs on: the base image by its
 * digest, the Debian packages, Node.js and the driver's npm packages. The driver's lock is the one that ships with the
 * journal, or that of a newer release the journal brought into use itself.
 */
final readonly class AgentImageLockReader
{
    /**
     * The processor names of an image's platform, by the name npm gives them.
     */
    private const array NPM_CPUS = [
        'amd64' => 'x64',
        'arm64' => 'arm64',
    ];

    /**
     * The platform whose folder the driver's lock is read from: npm writes one lock for all of them.
     */
    private const string LOCK_PLATFORM = 'linux/amd64';

    /**
     * @param  Filesystem  $files
     * @param  DriverReleaseLog  $releases
     * @param  Option<DriverLock>  $lock  the driver's lock to read in place of the one in use
     */
    public function __construct(
        private Filesystem $files,
        private DriverReleaseLog $releases,
        private Option $lock = new None(),
    ) {}

    /**
     * The reader of the same locks with this one for the driver.
     */
    public function withLock(DriverLock $lock): self
    {
        return clone ($this, ['lock' => new Some($lock)]);
    }

    /**
     * The lock the provider's driver is installed from: the one that ships with the journal, unless the journal brought
     * a newer release into use.
     */
    public function lockOf(AccountProvider $provider): DriverLock
    {
        if ($this->lock->isDefined()) {
            return $this->lock->get();
        }

        $folder = $this->npmFolder($provider->files()->resourceFolder(), self::LOCK_PLATFORM);

        $shipped = DriverLock::of(
            $this->files->get("{$folder}/package.json"),
            $this->files->get("{$folder}/package-lock.json"),
        );

        return $this->releases->current($provider->key())
            ->filter(static fn (DriverLock $lock): bool => $lock->isNewerThan($shipped))
            ->getOrElse($shipped);
    }

    /**
     * The base image, named with its digest.
     */
    public function base(string $platform): string
    {
        return trim($this->files->get($this->sharedFolder($platform).'/base.ref'));
    }

    /**
     * The texts of the locks the build folder keeps beside the recipe, by their name there, so the folder's digest
     * changes with them.
     *
     * @param  AccountProvider  $provider
     * @param  string  $platform
     * @return array<string, string>
     */
    #[KeyedByName('the file in the build folder')]
    public function texts(AccountProvider $provider, string $platform): array
    {
        $shared = $this->sharedFolder($platform);
        $lock = $this->lockOf($provider);

        return [
            'packages.lock' => $this->files->get("{$shared}/packages.lock"),
            'node.lock' => $this->files->get("{$shared}/node.lock"),
            'gh.lock' => $this->files->get("{$shared}/gh.lock"),
            'npm/package.json' => $lock->packageJson,
            'npm/package-lock.json' => $lock->packageLock,
        ];
    }

    /**
     * Every file the build folder needs beside its texts: the Debian packages, Node.js, the GitHub command line and the
     * npm packages of the driver that run on the platform.
     *
     * @param  AccountProvider  $provider
     * @param  string  $platform
     * @return list<LockedFile>
     */
    public function files(AccountProvider $provider, string $platform): array
    {
        return [
            ...$this->packages($platform),
            $this->node($platform),
            $this->githubCommandLine($platform),
            ...self::npmPackages($this->lockOf($provider), $platform),
        ];
    }

    /**
     * The Debian packages, each under debs in the build folder.
     *
     * @param  string  $platform
     * @return list<LockedFile>
     */
    private function packages(string $platform): array
    {
        $packages = [];

        foreach ($this->lockLines(
            $this->sharedFolder($platform).'/packages.lock',
        ) as [$name, $version, $file, $digest, $url]) {
            $packages[] = LockedFile::of($url, "debs/{$file}", 'sha256', $digest);
        }

        return $packages;
    }

    /**
     * Node.js, as node.tar.xz in the build folder.
     */
    private function node(string $platform): LockedFile
    {
        return $this->archiveOf('node.lock', $platform, 'node.tar.xz');
    }

    /**
     * The GitHub command line, as gh.tar.gz in the build folder.
     */
    private function githubCommandLine(string $platform): LockedFile
    {
        return $this->archiveOf('gh.lock', $platform, 'gh.tar.gz');
    }

    /**
     * The one archive the shared lock names, under its name in the build folder.
     */
    private function archiveOf(string $lock, string $platform, string $name): LockedFile
    {
        [[$file, $digest, $url]] = $this->lockLines("{$this->sharedFolder($platform)}/{$lock}");

        return LockedFile::of($url, $name, 'sha256', $digest);
    }

    /**
     * The npm packages of the driver's lock that install on the platform, each under npm/tarballs; a package for musl
     * is left out, as the base image runs glibc.
     *
     * @param  DriverLock  $driver
     * @param  string  $platform
     * @return list<LockedFile>
     */
    private static function npmPackages(DriverLock $driver, string $platform): array
    {
        $lock = json_decode($driver->packageLock, true, flags: JSON_THROW_ON_ERROR);
        $cpu = self::NPM_CPUS[self::architectureOf($platform)];
        $packages = [];

        foreach ($lock['packages'] as $key => $package) {
            $installs = Option::fromValue($key)->isDefined() && self::runsOn(
                $package,
                $cpu,
            ) && ! str_ends_with($key, '-musl');

            if ($installs) {
                $packages[] = self::npmFileOf($package);
            }
        }

        return $packages;
    }

    /**
     * A package of an npm lock, with its digest taken from its integrity.
     *
     * @param  array{resolved: string, integrity: string}  $package
     * @return LockedFile
     */
    private static function npmFileOf(array $package): LockedFile
    {
        [$algorithm, $encoded] = explode('-', $package['integrity'], 2);
        $digest = bin2hex((string) base64_decode($encoded, true));
        $path = 'npm/tarballs/'.basename($package['resolved']);

        return LockedFile::of($package['resolved'], $path, $algorithm, $digest);
    }

    /**
     * Whether an npm package runs on Linux with the processor.
     *
     * @param  array{os?: list<string>, cpu?: list<string>}  $package
     * @param  string  $cpu
     * @return bool
     */
    private static function runsOn(array $package, string $cpu): bool
    {
        return in_array('linux', $package['os'] ?? ['linux'], true) && in_array($cpu, $package['cpu'] ?? [$cpu], true);
    }

    /**
     * The fields of each line of a lock, its comment lines left out.
     *
     * @param  string  $path
     * @return list<list<string>>
     */
    private function lockLines(string $path): array
    {
        $lines = [];

        foreach (explode("\n", $this->files->get($path)) as $line) {
            if (Option::fromValue($line)->isDefined() && ! str_starts_with($line, '#')) {
                $lines[] = explode("\t", $line);
            }
        }

        return $lines;
    }

    /**
     * The shared locks of the platform.
     */
    private function sharedFolder(string $platform): string
    {
        return __DIR__.'/resources/locks/'.self::folderOf($platform);
    }

    /**
     * The driver's npm lock of the platform.
     */
    private function npmFolder(string $providerFolder, string $platform): string
    {
        return "{$providerFolder}/locks/".self::folderOf($platform);
    }

    /**
     * The folder name of a platform, such as linux-arm64 for linux/arm64.
     */
    private static function folderOf(string $platform): string
    {
        return str_replace('/', '-', $platform);
    }

    /**
     * The processor of a platform, such as arm64 for linux/arm64.
     */
    private static function architectureOf(string $platform): string
    {
        return explode('/', $platform)[1];
    }
}
