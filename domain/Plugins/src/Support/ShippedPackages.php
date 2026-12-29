<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Container\Attributes\Scoped;

/**
 * The packages the journal ships, each in the folder of its key.
 */
#[Scoped]
final readonly class ShippedPackages
{
    /**
     * The folder of the packages, one folder per key.
     */
    private const string FOLDER = __DIR__.'/../../resources/packages';

    public function __construct(private Filesystem $disk) {}

    /**
     * Every package the journal ships.
     *
     * @return list<PluginPackage>
     */
    public function all(): array
    {
        $folders = array_values($this->disk->directories(self::FOLDER));

        return array_map(PluginPackage::of(?, $this->disk), $folders);
    }

    /**
     * The folder of the package with the key; refused when the journal ships none.
     */
    public function folderOf(string $key): string
    {
        $folder = self::FOLDER.'/'.$key;

        if (! $this->isShipped($key, $folder)) {
            throw PluginRefused::unknownPackage($key);
        }

        return $folder;
    }

    /**
     * The built-in package for the original source key.
     */
    public function packageOf(string $key): PluginPackage
    {
        return PluginPackage::of($this->folderOf($key), $this->disk);
    }

    /**
     * Whether a plugin of this name comes with the journal.
     */
    private function isShipped(string $key, string $folder): bool
    {
        return preg_match(PackageStager::FOLDER_NAME, $key) === 1
            && $this->disk->isFile("{$folder}/".PluginPackage::MANIFEST);
    }
}
