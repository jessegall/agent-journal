<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Updates\Contracts\BuildValue;
use Illuminate\Filesystem\Filesystem;
use Override;

/**
 * The number of the writer: a digest of every file it is made of, the image with its PHP included, as recorded when the
 * journal was built, else worked out from the files.
 */
final class StillRules implements BuildValue
{
    private const array FOLDERS = ['src/Still', 'resources/still'];

    private const string DOCKERFILE = 'still.Dockerfile';

    /**
     * @var Option<string>
     */
    private Option $number;

    public function __construct(
        private readonly Filesystem $files,
        private readonly string $root = __DIR__.'/../..',
        private readonly string $record = __DIR__.'/../../../../bootstrap/cache/still-writer',
    ) {
        $this->number = new None();
    }

    /**
     * The number of the writer of this build.
     */
    public function number(): string
    {
        foreach ($this->number as $number) {
            return $number;
        }

        $number = $this->recordedNumber();

        $this->number = new Some($number);

        return $number;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function record(): void
    {
        $this->files->ensureDirectoryExists(dirname($this->record));

        $this->files->put($this->record, $this->digest());
    }

    /**
     * The digest of the files of the writer as they are now.
     */
    private function digest(): string
    {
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

        return hash_final($hash);
    }

    /**
     * The recorded number, or the digest.
     */
    private function recordedNumber(): string
    {
        if (! $this->files->isFile($this->record)) {
            return $this->digest();
        }

        return $this->files->get($this->record);
    }
}
