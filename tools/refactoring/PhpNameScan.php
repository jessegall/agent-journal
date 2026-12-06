<?php

declare(strict_types=1);

use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{names: list<DeclaredName>, traitUserParents: array<string, list<string>>}>
 */
final readonly class PhpNameScan implements FileScan
{
    public function __construct(private string $root) {}

    public function key(): string
    {
        $files = [
            'declared-names.php',
            'name-grammar.php',
            'name-word-splitting.php',
            'php-parse.php',
            'promoted-parameters.php',
        ];
        $versions = array_map(fn (string $file) => sha1_file(__DIR__."/{$file}"), $files);

        return 'php-names-'.sha1(implode('', $versions));
    }

    public function resultsIn(ParsedFile $file): array
    {
        return [
            declaredNameFactsIn(projectPath($file->path, $this->root), $file->code, toolTree($file->path, $file->code)),
        ];
    }
}
