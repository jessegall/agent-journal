<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

final readonly class FrontendFileList
{
    public function __construct(private string $root) {}

    /**
     * @param  list<string>  $extensions
     * @return iterable<string>
     */
    public function paths(array $extensions): iterable
    {
        $roots = [$this->root.'/resources/js', ...(glob($this->root.'/domain/*/resources/js') ?: [])];

        foreach (array_filter($roots, is_dir(...)) as $root) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));

            foreach ($files as $file) {
                if ($file instanceof SplFileInfo && in_array($file->getExtension(), $extensions, true)) {
                    yield $file->getPathname();
                }
            }
        }
    }
}
