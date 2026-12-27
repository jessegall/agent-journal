<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Dto\PackedPrivateFiles;
use Illuminate\Filesystem\Filesystem;

/**
 * Verifies the contents of a private transfer before it becomes readable by its one destination.
 */
final readonly class PrivateBundleFiles
{
    public const int MAX_BYTES = 17 * 1024 * 1024;

    public function __construct(private BundleFiles $bundles, private Filesystem $files) {}

    /**
     * The manifest of a private file transfer only when it holds exactly the selected paths.
     *
     * @param  ProjectBundleContract  $bundle
     * @param  string  $path
     * @return Option<PackedPrivateFiles>
     */
    public function keep(ProjectBundleContract $bundle, string $path): Option
    {
        if (! $this->files->isFile($path) || $this->files->size($path) > self::MAX_BYTES) {
            return new None();
        }

        $paths = $this->pathsIn($this->files->get($path));

        if ($paths !== $bundle->privatePaths) {
            return new None();
        }

        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);
        $output = $this->bundles->pathOf($staged);

        $this->files->chmod($path, 0600);

        if (! $this->files->move($path, $output)) {
            return new None();
        }

        $manifest = BundleManifestData::validateAndCreate([
            'bytes' => $this->files->size($output),
            'digest' => $this->files->hash($output, 'sha256'),
        ]);

        return new Some(new PackedPrivateFiles($manifest));
    }

    /**
     * The private transfer after all its parts arrived and matched the original manifest.
     *
     * @param  ProjectBundleContract  $bundle
     * @return Option<PackedPrivateFiles>
     */
    public function inspect(ProjectBundleContract $bundle): Option
    {
        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);

        foreach ($bundle->manifest as $manifest) {
            if ($manifest->bytes <= self::MAX_BYTES) {
                return $this->bundles->assemble($staged, $manifest)->flatMap($this->keep($bundle, ?));
            }
        }

        return new None();
    }

    /**
     * The paths in a complete private payload, empty if any line is malformed.
     *
     * @param  string  $contents
     * @return list<string>
     */
    private function pathsIn(string $contents): array
    {
        $paths = [];

        foreach (explode("\n", rtrim($contents, "\n")) as $line) {
            $fields = explode("\t", $line);

            if (count($fields) !== 2 || base64_decode($fields[1], true) === false) {
                return [];
            }

            $paths[] = $fields[0];
        }

        return $paths;
    }
}
