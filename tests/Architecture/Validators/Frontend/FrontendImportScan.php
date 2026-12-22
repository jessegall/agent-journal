<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Support\FrontendFileList;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Support\ScanCache\ParsedFile;

/**
 * @extends CodeValidator<string>
 */
final readonly class FrontendImportScan extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'frontend-imports-'.sha1(FrontendLayout::IMPORT);
    }

    /**
     * The script files of the frontend.
     *
     * @return list<string>
     */
    #[Override]
    public function alsoReads(): array
    {
        return iterator_to_array(new FrontendFileList(base_path())->paths(['js', 'ts', 'vue']), false);
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        self::regexMatchAll(FrontendLayout::IMPORT, $file->code, $found);

        return array_values(array_unique($found[2]));
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase {};
    }
}
