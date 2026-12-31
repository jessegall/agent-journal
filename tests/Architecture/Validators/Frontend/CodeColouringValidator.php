<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\FrontendLayout;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a second place that colours code or opens an editor for it, apart from the one component for all code.
 *
 * @extends CodeValidator<string>
 */
final readonly class CodeColouringValidator extends CodeValidator
{
    /**
     * Each module that colours code, with the files that may import it.
     */
    private const array IMPORTERS = [
        'codeColors' => ['CodeLines.vue', 'CodeFile.vue', 'RichText.vue'],
        'codeGrammars' => ['codeColors.ts', 'codeColorsExtension.ts'],
        'CodeFile.vue' => ['CodeLines.vue'],
        'codemirror' => ['CodeFile.vue', 'MarkdownEditor.vue'],
        'highlight' => [
            'CodeFile.vue',
            'codeColors.ts',
            'codeColorsExtension.ts',
            'markdownLanguage.ts',
            'scriptLanguage.ts',
        ],
    ];

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'code-colouring:2-'.sha1(FrontendLayout::IMPORT);
    }

    #[Override]
    public function fileNames(): array
    {
        return ['*.ts', '*.vue'];
    }

    #[Override]
    public function paths(): array
    {
        return [base_path('resources/js'), base_path('domain')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.test.ts')) {
            return [];
        }

        self::regexMatchAll(FrontendLayout::IMPORT, $file->code, $found);

        $path = substr($file->path, strlen(base_path()) + 1);
        $findings = [];

        foreach (array_unique($found[2]) as $module) {
            $allowed = self::IMPORTERS[basename($module, '.ts')] ?? null;

            if ($allowed !== null && ! in_array(basename($file->path), $allowed, true)) {
                $findings[] = "{$path} imports {$module}";
            }
        }

        return $findings;
    }

    #[Override]
    public function message(): string
    {
        return 'Draw code with CodeLines from @components/code, or with RichText for the HTML of a text; only they colour.';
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
                        'a second component that colours code is found, one that uses CodeLines is fine',
                        [
                            'tests/Fixtures/CodeColouring/SecondCodeView.vue',
                            'tests/Fixtures/CodeColouring/PlainView.vue',
                        ],
                        [
                            'tests/Fixtures/CodeColouring/SecondCodeView.vue imports @shared/codeColors',
                            'tests/Fixtures/CodeColouring/SecondCodeView.vue imports @shared/codeGrammars',
                            'tests/Fixtures/CodeColouring/SecondCodeView.vue imports @lezer/highlight',
                            'tests/Fixtures/CodeColouring/SecondCodeView.vue imports codemirror',
                        ],
                    ),
                ];
            }
        };
    }
}
