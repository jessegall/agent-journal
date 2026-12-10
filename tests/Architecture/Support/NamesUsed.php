<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name a file's code refers to, as NameScan reads it.
 *
 * @extends ArchitectureValidator<NameUse>
 */
final readonly class NamesUsed extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'names-used-2';
    }

    public function collect(ParsedFile $file): array
    {
        return NameScan::of($file);
    }
}
