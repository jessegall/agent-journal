<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\LanguageFile;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\CodeStyle\LanguageFileFormatter;

/**
 * Finds a language file with nested arrays, without its segments, or with a text over several lines.
 *
 * @extends CodeValidator<string>
 */
final readonly class LanguageFileValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'language-files:1';
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Support/LanguageFile.php'),
        ];
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('lang'),
            base_path('domain'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $isLanguageFile = str_contains("/{$path}", '/lang/');

        if (! $isLanguageFile || LanguageFile::of($file->statements)->written() === $file->code) {
            return [];
        }

        return [
            $path,
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'Write each key of a language file out in full, in segments under a divider, with its text on one line. Do it with '
            .'php tools/refactor language-files --apply';
    }

    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new LanguageFileFormatter();
    }

    // ----------[ Tests ]----------

    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'nested keys and a broken text are found, a flat file in segments is fine',
                        [
                            'tests/Fixtures/LanguageFiles/lang/en',
                        ],
                        [
                            'tests/Fixtures/LanguageFiles/lang/en/nested.php',
                        ],
                    ),
                ];
            }
        };
    }
}
