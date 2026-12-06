<?php

declare(strict_types=1);

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

require_once __DIR__.'/FrontendSourceReader.php';

/**
 * @implements FileScan<DeclaredName>
 */
final readonly class FrontendNameScan implements FileScan
{
    private const string LISTER = __DIR__.'/list-frontend-names.ts';

    public function __construct(private string $root, private FrontendSourceReader $reader) {}

    public static function forRoot(string $root): self
    {
        return new self($root, new FrontendSourceReader(self::LISTER));
    }

    public function key(): string
    {
        $version = sha1_file(self::LISTER).sha1_file(__DIR__.'/frontendNames.ts')
            .sha1_file(__DIR__.'/frontendSources.ts')
            .sha1_file(__DIR__.'/declared-names.php').sha1_file(__DIR__.'/name-word-splitting.php');

        return 'frontend-names-'.sha1($version);
    }

    public function resultsIn(ParsedFile $file): array
    {
        $path = projectPath($file->path, $this->root);

        return array_map(
            fn (array $name) => new DeclaredName(...$name),
            $this->reader->read($path, $file->code),
        );
    }
}
