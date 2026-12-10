<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class FrontendImportScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'frontend-imports-'.sha1(FrontendLayout::IMPORT);
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(FrontendLayout::IMPORT, $file->code, $found);

        return array_values(array_unique($found[2]));
    }
}
