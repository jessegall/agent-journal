<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Generator;
use Tests\Support\ScanCache\DomainFileReader;

final readonly class FrontendFileList
{
    public function __construct(private string $root) {}

    /**
     * @param  list<string>  $extensions
     * @return Generator<mixed, string>
     */
    public function paths(array $extensions): Generator
    {
        $roots = [
            $this->root.'/resources/js',
            ...(DomainFileReader::pathsMatching($this->root.'/domain/*/resources/js')),
        ];

        foreach (array_filter($roots, is_dir(...)) as $root) {
            $files = DomainFileReader::filesUnder($root);

            foreach ($files as $file) {
                if (in_array($file->getExtension(), $extensions, true)) {
                    yield $file->getPathname();
                }
            }
        }
    }
}
