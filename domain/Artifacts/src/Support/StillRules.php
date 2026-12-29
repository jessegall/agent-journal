<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Filesystem\Filesystem;

/**
 * The number of the writer as it is now: a digest of every file it is made of, the image with its PHP included.
 */
final class StillRules
{
    private const array FOLDERS = ['src/Still', 'resources/still'];

    private const string DOCKERFILE = 'still.Dockerfile';

    /**
     * @var Option<string>
     */
    private Option $number;

    public function __construct(private readonly Filesystem $files, private readonly string $root = __DIR__.'/../..')
    {
        $this->number = new None();
    }

    public function number(): string
    {
        foreach ($this->number as $number) {
            return $number;
        }

        $root = $this->root;
        $paths = [$root.'/'.self::DOCKERFILE];

        foreach (self::FOLDERS as $folder) {
            foreach ($this->files->allFiles($root.'/'.$folder) as $file) {
                $paths[] = $file->getPathname();
            }
        }

        sort($paths);

        $hash = hash_init('sha256');

        foreach ($paths as $path) {
            $content = $this->files->get($path);

            hash_update($hash, substr($path, strlen($root)).':'.strlen($content).':'.$content);
        }

        $number = hash_final($hash);

        $this->number = new Some($number);

        return $number;
    }
}
