<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * The number of the public writer as it is now: a digest of every file it is made of beside the private one.
 */
final readonly class PublicStillRules
{
    private const string FOLDER = 'src/Release';

    private const string PROGRAM = 'resources/still/release.php';

    public function __construct(private Filesystem $files, private string $root = __DIR__.'/../..') {}

    public function number(): string
    {
        $paths = array_map(
            static fn ($file): string => $file->getPathname(),
            $this->files->allFiles($this->root.'/'.self::FOLDER),
        );

        $paths[] = $this->root.'/'.self::PROGRAM;

        sort($paths);

        $hash = hash_init('sha256');

        foreach ($paths as $path) {
            $content = $this->files->get($path);

            hash_update($hash, substr($path, strlen($this->root)).':'.strlen($content).':'.$content);
        }

        return hash_final($hash);
    }
}
