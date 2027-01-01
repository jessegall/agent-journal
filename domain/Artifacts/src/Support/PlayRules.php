<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use Illuminate\Filesystem\Filesystem;

/**
 * The number of the writer of playing files as it is now: that of the still writer and a digest of the files of playing.
 */
final readonly class PlayRules
{
    private const array FOLDERS = ['src/Still', 'resources/still'];

    public function __construct(
        private StillRules $stills,
        private Filesystem $files,
        private string $root = __DIR__.'/../..',
    ) {}

    /**
     * The number that changes when a playing file would be written differently.
     */
    public function number(): string
    {
        $paths = [];

        foreach (self::FOLDERS as $folder) {
            foreach ($this->files->allFiles($this->root.'/'.$folder) as $file) {
                if (str_starts_with(strtolower($file->getFilename()), 'play')) {
                    $paths[] = $file->getPathname();
                }
            }
        }

        sort($paths);

        $hash = hash_init('sha256');

        hash_update($hash, $this->stills->number());

        foreach ($paths as $path) {
            $content = $this->files->get($path);

            hash_update($hash, substr($path, strlen($this->root)).':'.strlen($content).':'.$content);
        }

        return hash_final($hash);
    }
}
