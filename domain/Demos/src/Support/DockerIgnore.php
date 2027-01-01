<?php

declare(strict_types=1);

namespace Domain\Demos\Support;

use Domain\Demos\Exceptions\DemoRefused;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Takes out of a saved copy what its .dockerignore excludes; a pattern it cannot apply exactly refuses the file.
 */
final readonly class DockerIgnore
{
    private const string NAME = '.dockerignore';

    private const int BYTES_LIMIT = 64 * 1024;

    public function __construct(private Filesystem $files) {}

    /**
     * Removes the excluded files from the folder.
     *
     * @param  string  $folder
     *
     * @throws DemoRefused when a line uses a negation, ** or a set of characters
     */
    public function apply(string $folder): void
    {
        $patterns = $this->patternsOf($folder);

        if ($patterns === []) {
            return;
        }

        foreach ($this->files->allFiles($folder, true) as $file) {
            if ($this->isExcluded($file->getRelativePathname(), $patterns)) {
                $this->files->delete($file->getPathname());
            }
        }
    }

    /**
     * The patterns of the file.
     *
     * @param  string  $folder
     * @return list<string>
     */
    private function patternsOf(string $folder): array
    {
        $path = "{$folder}/".self::NAME;

        if (! $this->files->isFile($path)) {
            return [];
        }

        throw_if($this->files->size($path) > self::BYTES_LIMIT, DemoRefused::fileTooLarge(self::NAME));

        $patterns = [];

        foreach (explode("\n", $this->files->get($path)) as $index => $line) {
            $pattern = trim($line);

            if (blank($pattern) || str_starts_with($pattern, '#')) {
                continue;
            }

            $isUnsupported = str_starts_with($pattern, '!') || str_contains($pattern, '**')
                || str_contains($pattern, '[') || str_contains($pattern, '\\');

            throw_if($isUnsupported, DemoRefused::ignorePattern($index + 1));

            $patterns[] = trim(Str::chopStart($pattern, './'), '/');
        }

        return $patterns;
    }

    /**
     * Whether the path or a folder above it matches a pattern.
     *
     * @param  string  $path
     * @param  list<string>  $patterns
     * @return bool
     */
    private function isExcluded(string $path, array $patterns): bool
    {
        $parts = explode('/', $path);

        foreach (array_keys($parts) as $index) {
            $above = implode('/', array_slice($parts, 0, $index + 1));

            if (array_any($patterns, fnmatch(?, $above, FNM_PATHNAME))) {
                return true;
            }
        }

        return false;
    }
}
