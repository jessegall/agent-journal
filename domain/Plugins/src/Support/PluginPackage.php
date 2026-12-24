<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Filesystem\Filesystem;

/**
 * The files of a plugin as its manifest names them in a folder: checked to be whole, safe and small enough before the
 * journal stages them, and pinned by one digest over the exact copy.
 */
final readonly class PluginPackage
{
    /**
     * The most bytes one file of a package may have.
     */
    public const int FILE_BYTES_LIMIT = 262_144;

    /**
     * The most bytes all files of a package may have together.
     */
    public const int TOTAL_BYTES_LIMIT = 1_048_576;

    /**
     * The name the manifest has in every package.
     */
    public const string MANIFEST = 'manifest.json';

    private function __construct(public string $folder, public PluginManifest $manifest) {}

    /**
     * The package in the folder after its manifest is checked, and every file it names is there and within the limits.
     */
    public static function of(string $folder, Filesystem $disk): self
    {
        $manifest = PluginManifest::fromJson((string) $disk->get("{$folder}/".self::MANIFEST));

        self::assertFiles($folder, $manifest->files, $disk);

        return new self($folder, $manifest);
    }

    /**
     * One digest over the manifest and every file it names, in a fixed order, so another copy has another digest.
     */
    public function digest(Filesystem $disk): string
    {
        $parts = [];

        foreach ([self::MANIFEST, ...$this->manifest->files] as $path) {
            $parts[$path] = $disk->hash("{$this->folder}/{$path}", 'sha256');
        }

        ksort($parts);

        return 'sha256:'.hash('sha256', (string) json_encode($parts));
    }

    /**
     * Refuses a file that is missing or too large, and a package with too many bytes.
     *
     * @param  string  $folder
     * @param  list<string>  $files
     * @param  Filesystem  $disk
     */
    private static function assertFiles(string $folder, array $files, Filesystem $disk): void
    {
        $total = 0;

        foreach ($files as $path) {
            if (! $disk->isFile("{$folder}/{$path}")) {
                throw PluginRefused::missingFile($path);
            }

            $bytes = $disk->size("{$folder}/{$path}");
            $total += $bytes;

            if ($bytes > self::FILE_BYTES_LIMIT || $total > self::TOTAL_BYTES_LIMIT) {
                throw PluginRefused::tooLarge();
            }
        }
    }
}
