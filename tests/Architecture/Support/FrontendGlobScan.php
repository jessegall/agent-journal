<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/** @extends ArchitectureValidator<string> */
final readonly class FrontendGlobScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'frontend-import-glob';
    }

    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll('/\bimport\.meta\.glob(?:<[^\n(]+>)?\(\s*([\'"])([^\'"\n]+)\1/', $file->code, $found);

        return array_values(array_unique($found[2]));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase {};
    }
}
