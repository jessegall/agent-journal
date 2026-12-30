<?php

declare(strict_types=1);

namespace App\Drivers\Dto;

use App\Drivers\Exceptions\DriverLockRefused;
use App\Engine\Attributes\RawData;

/**
 * One version of an npm package as the registry describes it: its file with the digest, where it runs, and the packages
 * it installs for the machine it runs on.
 */
final readonly class NpmPackage
{
    /**
     * What a lock keeps of a package beside its version, its file and its digest.
     */
    private const array LOCKED_FIELDS = ['cpu', 'license', 'bin', 'engines', 'optionalDependencies', 'os'];

    /**
     * The scripts npm runs when it installs a package.
     */
    private const array INSTALL_SCRIPTS = ['preinstall', 'install', 'postinstall'];

    /**
     * @param  string  $name
     * @param  string  $version
     * @param  array<string, mixed>  $fields
     */
    private function __construct(
        public string $name,
        public string $version,
        #[RawData('the package as the npm registry answers it')]
        private array $fields,
    ) {}

    /**
     * The package the registry describes with the fields, whose file lies in the registry under a digest.
     *
     * @param  array<string, mixed>  $fields
     * @param  string  $registry
     * @return self
     *
     * @throws DriverLockRefused
     */
    public static function fromRegistry(array $fields, string $registry): self
    {
        $package = new self($fields['name'], $fields['version'], $fields);

        $isInRegistry = str_starts_with($package->file(), "{$registry}/");
        $hasDigest = str_starts_with($package->digest(), 'sha512-');

        if (! $isInRegistry || ! $hasDigest) {
            throw DriverLockRefused::uncheckable($package->name);
        }

        return $package;
    }

    /**
     * The packages it needs on every machine, by name.
     *
     * @return array<string, string>
     */
    public function dependencies(): array
    {
        return $this->fields['dependencies'] ?? [];
    }

    /**
     * The packages it installs for one machine each, with the package and version each stands for, by name.
     *
     * @return array<string, array{string, string}>
     */
    public function machinePackages(): array
    {
        $packages = [];

        foreach ($this->fields['optionalDependencies'] ?? [] as $folder => $wanted) {
            $packages[$folder] = self::packageAndVersion($folder, $wanted);
        }

        return $packages;
    }

    /**
     * The package as a lock keeps it. npm runs the install scripts of a package only when its lock says it has any.
     *
     * @return array<string, mixed>
     */
    public function lockFields(): array
    {
        $scripts = array_intersect_key($this->fields['scripts'] ?? [], array_flip(self::INSTALL_SCRIPTS));

        $fields = [
            'version' => $this->version,
            'resolved' => $this->file(),
            'integrity' => $this->digest(),
        ];

        if ($scripts !== []) {
            $fields['hasInstallScript'] = true;
        }

        return [...$fields, ...array_intersect_key($this->fields, array_flip(self::LOCKED_FIELDS))];
    }

    /**
     * Where its file is downloaded.
     */
    private function file(): string
    {
        return $this->fields['dist']['tarball'] ?? throw DriverLockRefused::uncheckable($this->name);
    }

    /**
     * The digest of its file, in the form npm writes it.
     */
    private function digest(): string
    {
        return $this->fields['dist']['integrity'] ?? throw DriverLockRefused::uncheckable($this->name);
    }

    /**
     * The package and the version in what a package says it installs: 1.2.0 under its name, or npm:name@1.2.0 for a
     * package that goes by another name.
     *
     * @param  string  $folder
     * @param  string  $wanted
     * @return array{string, string}
     */
    private static function packageAndVersion(string $folder, string $wanted): array
    {
        if (! str_starts_with($wanted, 'npm:')) {
            return [$folder, $wanted];
        }

        $location = (int) strrpos($wanted, '@');

        return [substr($wanted, 4, $location - 4), substr($wanted, $location + 1)];
    }
}
