<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use FrontendSourceReader;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @extends ArchitectureValidator<array{line: int, shape: string}>
 */
final readonly class ScriptShapeScan extends ArchitectureValidator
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
        return 'script-shapes';
    }

    public function codeFiles(): array
    {
        return [self::LISTER, self::TOOLS.'/frontendSources.ts'];
    }

    public function collect(ParsedFile $file): array
    {
        return $this->reader->read($file->path, $file->code);
    }
}
