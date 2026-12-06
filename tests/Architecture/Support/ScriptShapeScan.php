<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use FrontendSourceReader;
use Tests\Support\ScanCache\FileScan;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @implements FileScan<array{line: int, shape: string}>
 */
final readonly class ScriptShapeScan implements FileScan
{
    private const string TOOLS = __DIR__.'/../../../tools/refactoring';

    private const string LISTER = self::TOOLS.'/list-script-shapes.ts';

    public function __construct(private FrontendSourceReader $reader) {}

    public static function make(): self
    {
        require_once self::TOOLS.'/FrontendSourceReader.php';

        return new self(new FrontendSourceReader(self::LISTER));
    }

    public function key(): string
    {
        return 'script-shapes-'.sha1(sha1_file(self::LISTER).sha1_file(self::TOOLS.'/frontendSources.ts'));
    }

    public function resultsIn(ParsedFile $file): array
    {
        return $this->reader->read($file->path, $file->code);
    }
}
