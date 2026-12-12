<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<string> */
final readonly class FrontendGlobScan extends CodeValidator
{
    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'frontend-import-glob';
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll('/\bimport\.meta\.glob(?:<[^\n(]+>)?\(\s*([\'"])([^\'"\n]+)\1/', $file->code, $found);

        return array_values(array_unique($found[2]));
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
